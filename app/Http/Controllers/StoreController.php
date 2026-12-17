<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Collection;
use App\Models\Event;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductType;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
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
        ]);
    }

    /**
     * Every public page, and every piece with its photographs, for crawlers:
     * the catalogue is drawn by JS. Two plain queries rather than a model per
     * piece, colourway and photograph.
     */
    public function sitemap(): Response
    {
        $photos = DB::table('product_images')->whereNull('deleted_at')
            ->orderBy('variant_id')->orderBy('position')->orderBy('id')
            ->get(['product_id', 'url'])->groupBy('product_id');

        return response()->view('store.sitemap', [
            'products' => Product::orderBy('id')->pluck('id'),
            'photos' => $photos,
        ])->header('Content-Type', 'application/xml');
    }

    /**
     * The catalogue. The sidebar's options are drawn here, in each list's API
     * order; the script only fills in their counts, from /products/facets.
     */
    public function products(): View
    {
        $options = fn (string $model) => $model::orderBy('id')->get(['id', 'name']);

        return view('store.products', ['options' => [
            'collection_id' => $options(Collection::class),
            'type_id' => $options(ProductType::class),
            'material_id' => $options(Material::class),
        ]]);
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

        // Each of its collections, by name, that has other pieces to show.
        $alongside = collect($data['collections'])
            ->map(fn (array $collection) => [
                'collection' => $collection,
                'pieces' => Product::alongside($collection['id'], $piece->id, self::ALONGSIDE_LIMIT),
            ])
            ->filter(fn (array $row) => $row['pieces']->isNotEmpty())
            ->values();

        return response()->view('store.product', [
            'product' => $piece,
            'data' => $data,
            'alongside' => $alongside,
            'chosen' => $chosen,
            'photo' => $chosen?->images->first() ?? $piece->variants->flatMap->images->first(),
        ]);
    }
}
