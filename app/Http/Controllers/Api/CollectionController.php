<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CollectionResource;
use App\Http\Resources\ColorSetResource;
use App\Models\Collection;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Themed groupings such as "Barra da Saia". A collection gathers colour sets —
 * a set may be in several, or in none — and deleting one leaves its colour sets
 * and pieces in place.
 */
class CollectionController extends Controller
{
    private const RULES = [
        'name' => ['required', 'string', 'max:120'],
        'description' => ['sometimes', 'string', 'max:5000'],
    ];

    /** List collections, searched by name with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, Collection::withDetail()->orderBy('id'), 'collections', CollectionResource::class);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->payload($request, self::RULES);

        $collection = Collection::create($data);

        return (new CollectionResource($collection->refresh()))->response()->setStatusCode(201);
    }

    public function show(Collection $collection): CollectionResource
    {
        return new CollectionResource($collection);
    }

    /** Its name and description. The cover has endpoints of its own and is left alone. */
    public function update(Request $request, Collection $collection): CollectionResource
    {
        $data = $this->payload($request, self::RULES);

        $collection->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);

        return new CollectionResource($collection);
    }

    /** The cover file stays; the sweep collects it once nothing points at it. */
    public function destroy(Collection $collection): CollectionResource
    {
        $collection->delete();

        return new CollectionResource($collection);
    }

    /** The colour sets this collection gathers. */
    public function colorSets(Collection $collection): array
    {
        return ['color_sets' => ColorSetResource::collection($collection->colorSets()->withDetail()->get())->resolve()];
    }

    /**
     * Replace which colour sets this collection gathers. Links rather than
     * moves: a set keeps whatever other collections it is in.
     */
    public function replaceColorSets(Request $request, Collection $collection): array
    {
        $data = $this->payload($request, [
            'color_set_ids' => ['present', 'list'],
            'color_set_ids.*' => ['integer:strict', 'exists:color_sets,id'],
        ]);

        $collection->colorSets()->sync(array_unique($data['color_set_ids']));

        return $this->colorSets($collection);
    }

    /** Upload the photograph that stands for this collection. */
    public function storeCover(Request $request, Collection $collection): CollectionResource
    {
        $file = $request->validate(['file' => ['required', 'file']])['file'];
        $url = Uploads::save($file, Uploads::COLLECTIONS);

        // The file it replaces is left for the sweep. A cover pointed at one of
        // the pieces' own photographs cannot take that photograph with it.
        $collection->update(['image_url' => $url]);

        return new CollectionResource($collection);
    }

    public function destroyCover(Collection $collection): CollectionResource
    {
        $collection->update(['image_url' => null]);

        return new CollectionResource($collection);
    }
}
