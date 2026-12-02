<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Product;
use Illuminate\View\View;

class StoreController extends Controller
{
    // The hero's stack of cards, and the row of pieces under it.
    private const STACK_LIMIT = 5;

    private const ROW_LIMIT = 10;

    private const PAST_EVENTS_LIMIT = 6;

    public function home(): View
    {
        // The shop's day: an event stays upcoming through its last day in Viana.
        $today = now('Europe/Lisbon')->toDateString();

        $pieces = Product::showcase(self::ROW_LIMIT);

        return view('store.home', [
            'stack' => $pieces->take(self::STACK_LIMIT),
            'pieces' => $pieces,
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
