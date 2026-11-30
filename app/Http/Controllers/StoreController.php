<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductType;
use Illuminate\View\View;

class StoreController extends Controller
{
    // Seven families and the "ver tudo" tile fill two rows of four.
    private const TYPES_LIMIT = 7;

    private const PAST_EVENTS_LIMIT = 6;

    public function home(): View
    {
        // The shop's day: an event stays upcoming through its last day in Viana.
        $today = now('Europe/Lisbon')->toDateString();

        $productTypes = ProductType::withPieces()->orderBy('id')->limit(self::TYPES_LIMIT)->get();
        ProductType::attachCovers($productTypes);
        $covers = $productTypes->map(fn (ProductType $type) => $type->getRelation('cover')['url'] ?? null)->filter();

        return view('store.home', [
            'productTypes' => $productTypes,
            'pieces' => Product::count(),
            // Four other pieces for the "Ver tudo" tile, one photograph each.
            'mosaic' => ProductImage::whereNotIn('url', $covers)->orderByDesc('product_id')->orderBy('position')
                ->limit(40)->get()->unique('product_id')->take(4)->pluck('url'),
            // The hero photograph is of this piece; its pill links to it while it exists.
            'heroPieceId' => Product::where('name', 'Caixa Redonda Filigrana')->value('id'),
            'upcoming' => Event::whereRaw('coalesce(ends_on, starts_on) >= ?', [$today])
                ->orderBy('starts_on')->orderBy('id')->get(),
            'past' => Event::whereRaw('coalesce(ends_on, starts_on) < ?', [$today])
                ->orderByDesc('starts_on')->orderByDesc('id')->limit(self::PAST_EVENTS_LIMIT)->get(),
            'today' => $today,
        ]);
    }

    /** The page is filled by its script; the piece is loaded here for the link preview. */
    public function product(int $product): View
    {
        $piece = Product::with('variants.images')->find($product);

        return view('store.product', [
            'productId' => $product,
            'product' => $piece,
            'photo' => $piece?->variants->flatMap->images->first(),
        ]);
    }
}
