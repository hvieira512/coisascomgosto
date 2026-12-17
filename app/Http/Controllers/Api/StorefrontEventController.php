<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorefrontEventRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\StorefrontEvent;
use Dedoc\Scramble\Attributes\Response as ApiResponse;
use Illuminate\Http\Response;

/**
 * Recording what a visitor did — the one public write outside /auth.
 *
 * It answers 204 and nothing else: the page never reads the result, and a
 * counter that puts an error in a shopper's console is worse than one that
 * missed an event. So an id that does not exist is dropped rather than refused;
 * only a malformed request is a 400.
 */
class StorefrontEventController extends Controller
{
    // Enforced by the storefront-events limiter, before the request gets here.
    // A visitor sends one event a page at most. The day's cap is what keeps a
    // script from forging the dashboard's figures: 300 rows, not 86,000.
    public const PER_MINUTE = 20;

    public const PER_DAY = 300;

    #[ApiResponse(400, 'Unknown kind, or a malformed body')]
    #[ApiResponse(403, 'Missing the X-Requested-With header')]
    #[ApiResponse(429, 'Too many events from this address')]
    public function store(StorefrontEventRequest $request): Response
    {
        $data = $request->validated();

        $productId = $data['product_id'] ?? null;
        $productName = $productId === null ? null : Product::whereKey($productId)->value('name');
        if ($productId !== null && $productName === null) {
            // Deleted between the page loading and this arriving, or somebody
            // poking at the endpoint. Nothing to count, nothing to say.
            return response()->noContent();
        }

        // Keep the enquiry, forget a colour that is not one of the piece's own.
        $variantId = $data['variant_id'] ?? null;
        if ($variantId !== null && ($productId === null
            || ! ProductVariant::where(['id' => $variantId, 'product_id' => $productId])->exists())) {
            $variantId = null;
        }

        $sizeId = $data['size_id'] ?? null;
        if ($sizeId !== null && ! Size::whereKey($sizeId)->exists()) {
            $sizeId = null;
        }

        $facet = $data['facet'] ?? null;
        if ($facet !== null && ! StorefrontEvent::FACETS[$facet][0]::whereKey($data['facet_id'] ?? null)->exists()) {
            return response()->noContent();
        }

        $term = $data['term'] ?? '';

        StorefrontEvent::create([
            'kind' => $data['kind'],
            'product_id' => $productId,
            // Outlives the piece, so its history can still be named once it is deleted.
            'product_name' => $productName,
            'variant_id' => $variantId,
            'size_id' => $sizeId,
            'facet' => $facet,
            'facet_id' => $facet !== null ? $data['facet_id'] : null,
            // Lowercased so two spellings do not split a count.
            'term' => $term !== '' ? mb_strtolower(StorefrontEvent::tidy($term)) : null,
            'results' => $data['results'] ?? null,
        ]);

        return response()->noContent();
    }
}
