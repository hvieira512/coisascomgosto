<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\View\View;

class StoreController extends Controller
{
    // The hero's stack of cards, and the row of pieces under it.
    private const STACK_LIMIT = 5;

    private const ROW_LIMIT = 10;

    public function home(): View
    {
        $pieces = Product::showcase(self::ROW_LIMIT);

        $series = Event::series();
        // The tradition with the most editions leads, the newest of them on a tie; a one-off never does.
        $featured = $series->filter(fn ($editions) => $editions->count() > 1)
            ->sortByDesc(fn ($editions) => $editions->count())->first();

        return view('store.home', [
            'stack' => $pieces->take(self::STACK_LIMIT),
            'pieces' => $pieces,
            'featured' => $featured,
            'series' => $series->reject(fn ($editions) => $editions === $featured)->values(),
            // The shop's day: an event is current through its last day in Viana.
            'today' => now('Europe/Lisbon')->toDateString(),
        ]);
    }

    /** The page is filled by its script; the piece is loaded here for the link preview. */
    public function product(int $product): Response
    {
        $piece = Product::with('variants.images')->find($product);

        // A missing piece keeps its own "not found" card, but says 404 so it leaves search results.
        return response()->view('store.product', [
            'productId' => $product,
            'product' => $piece,
            'photo' => $piece?->variants->flatMap->images->first(),
        ], $piece ? 200 : 404);
    }
}
