<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\Paginates;
use App\Http\Controllers\Controller;
use App\Http\Requests\CollectionColorSetsRequest;
use App\Http\Requests\CollectionRequest;
use App\Http\Requests\PhotoUploadRequest;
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
    use Paginates;

    /** List collections, searched by name with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, Collection::withDetail()->orderBy('id'), 'collections', CollectionResource::class);
    }

    public function store(CollectionRequest $request): JsonResponse
    {
        $collection = Collection::create($request->validated());

        return (new CollectionResource($collection->refresh()))->response()->setStatusCode(201);
    }

    public function show(Collection $collection): CollectionResource
    {
        return new CollectionResource($collection);
    }

    /** Its name and description. The cover has endpoints of its own and is left alone. */
    public function update(CollectionRequest $request, Collection $collection): CollectionResource
    {
        $collection->update($request->replacement());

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
    public function replaceColorSets(CollectionColorSetsRequest $request, Collection $collection): array
    {
        $collection->colorSets()->sync(array_unique($request->validated('color_set_ids')));

        return $this->colorSets($collection);
    }

    /** Upload the photograph that stands for this collection. */
    public function storeCover(PhotoUploadRequest $request, Collection $collection): CollectionResource
    {
        $url = Uploads::save($request->validated('file'), Uploads::COLLECTIONS);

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
