<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateApi;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\StorefrontEvent;
use Dedoc\Scramble\Attributes\Response as ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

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
    // A visitor sends one event a page at most. The day's cap is what keeps a
    // script from forging the dashboard's figures: 300 rows, not 86,000.
    public const PER_MINUTE = 20;

    public const PER_DAY = 300;

    #[ApiResponse(400, 'Unknown kind, or a malformed body')]
    #[ApiResponse(403, 'Missing the X-Requested-With header')]
    #[ApiResponse(429, 'Too many events from this address')]
    public function store(Request $request): Response
    {
        // First, before any work. The address is used here and never stored.
        $minute = 'storefront-events:'.$request->ip();
        $day = 'storefront-events-day:'.$request->ip();
        if (RateLimiter::tooManyAttempts($minute, self::PER_MINUTE) || RateLimiter::tooManyAttempts($day, self::PER_DAY)) {
            $this->fail(429, 'Too many events. Slow down.');
        }
        RateLimiter::hit($minute, 60);
        RateLimiter::hit($day, 86400);

        // A crawler cannot set a header outside the CORS safelist, and a
        // cross-site form cannot set one at all.
        if (! $request->hasHeader(AuthenticateApi::REQUIRED_HEADER)) {
            $this->fail(403, AuthenticateApi::REQUIRED_HEADER.' header required');
        }

        $data = $this->payload($request, [
            'kind' => ['required', 'string', Rule::in(StorefrontEvent::KINDS)],
            'product_id' => ['sometimes', 'filled', 'integer:strict'],
            'variant_id' => ['sometimes', 'filled', 'integer:strict'],
            'size_id' => ['sometimes', 'filled', 'integer:strict'],
            'facet' => ['sometimes', 'string', Rule::in(array_keys(StorefrontEvent::FACETS))],
            'facet_id' => ['sometimes', 'filled', 'integer:strict'],
            'term' => ['sometimes', 'string'],
            'results' => ['sometimes', 'filled', 'integer:strict', 'max:2147483647'],
        ], ['kind.in' => 'kind must be one of: '.implode(', ', StorefrontEvent::KINDS).'.']);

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
        if ($facet !== null && ! DB::table(StorefrontEvent::FACETS[$facet][0])->where('id', $data['facet_id'] ?? null)->exists()) {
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
