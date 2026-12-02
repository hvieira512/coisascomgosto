<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Event;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class StoreController extends Controller
{
    // The hero's stack of cards, and the row of pieces under it.
    private const STACK_LIMIT = 5;

    private const ROW_LIMIT = 10;

    // "Mais da mesma coleção" under a piece: one row of four from lg.
    private const ALONGSIDE_LIMIT = 4;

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

    /**
     * Drawn here in full, so nothing moves when the script arrives; the script
     * gets the same piece as JSON for choosing colours and sizes.
     */
    public function product(Request $request, int $product): Response
    {
        $piece = Product::find($product)?->loadDetail();

        // A missing piece keeps its own "not found" card, but says 404 so it leaves search results.
        if (! $piece) {
            return response()->view('store.product', ['product' => null], 404);
        }

        // ?cor= is the colour a shared link was copied in.
        $chosen = $piece->variants->firstWhere('id', (int) $request->query->get('cor'))
            ?? $piece->coverVariant()
            ?? $piece->variants->first();

        $data = (new ProductResource($piece))->resolve($request);

        // The first of its collections, by name, with other pieces to show; asked one at a time.
        $alongside = collect($data['collections'])->lazy()
            ->map(fn (array $collection) => [
                'collection' => $collection,
                'pieces' => Product::alongside($collection['id'], $piece->id, self::ALONGSIDE_LIMIT),
            ])
            ->first(fn (array $row) => $row['pieces']->isNotEmpty());

        return response()->view('store.product', [
            'product' => $piece,
            'data' => $data,
            'alongside' => $alongside,
            'chosen' => $chosen,
            'photo' => $chosen?->images->first() ?? $piece->variants->flatMap->images->first(),
        ]);
    }
}
