<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CollectionResource;
use App\Http\Resources\ColorSetResource;
use App\Models\Collection;
use App\Models\ColorSet;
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
        'image_url' => ['sometimes', 'string', 'max:500'],
    ];

    /** List collections, searched by name with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, Collection::withDetail()->orderBy('id'), 'collections', CollectionResource::class);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->payload($request, self::RULES);
        $this->rejectTakenName(Collection::class, 'Collection', $data['name']);

        $collection = Collection::create($data);

        return (new CollectionResource($this->find($collection->id)))->response()->setStatusCode(201);
    }

    public function show(int $collection): CollectionResource
    {
        return new CollectionResource($this->find($collection));
    }

    public function update(Request $request, int $collection): CollectionResource
    {
        $data = $this->payload($request, self::RULES);
        $row = $this->find($collection);
        $this->rejectTakenName(Collection::class, 'Collection', $data['name'], $row->id);

        $row->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'image_url' => $data['image_url'] ?? null,
        ]);

        return new CollectionResource($this->find($row->id));
    }

    /** The cover file stays; the sweep collects it once nothing points at it. */
    public function destroy(int $collection): CollectionResource
    {
        $row = $this->find($collection);
        $row->delete();

        return new CollectionResource($row);
    }

    /** The colour sets this collection gathers. */
    public function colorSets(int $collection): array
    {
        $row = $this->find($collection);

        return ['color_sets' => ColorSetResource::collection($row->colorSets()->withDetail()->get())->resolve()];
    }

    /**
     * Replace which colour sets this collection gathers. Links rather than
     * moves: a set keeps whatever other collections it is in.
     */
    public function replaceColorSets(Request $request, int $collection): array
    {
        $data = $this->payload($request, [
            'color_set_ids' => ['present', 'list'],
            'color_set_ids.*' => ['integer:strict'],
        ]);
        $row = $this->find($collection);
        $this->rejectUnknownIds(ColorSet::class, $data['color_set_ids'], 'colour set');

        $row->colorSets()->sync(array_unique($data['color_set_ids']));

        return $this->colorSets($row->id);
    }

    /** Upload the photograph that stands for this collection. */
    public function storeCover(Request $request, int $collection): CollectionResource|JsonResponse
    {
        $file = $request->validate(['file' => ['required', 'file']])['file'];
        $row = $this->find($collection);
        $replacing = $row->image_url !== null;
        $url = Uploads::save($file, Uploads::COLLECTIONS);

        // The file it replaces is left for the sweep. A cover pointed at one of
        // the pieces' own photographs cannot take that photograph with it.
        $row->update(['image_url' => $url]);

        $resource = new CollectionResource($this->find($row->id));

        return $replacing ? $resource : $resource->response()->setStatusCode(201);
    }

    public function destroyCover(int $collection): CollectionResource
    {
        $row = $this->find($collection);
        $row->update(['image_url' => null]);

        return new CollectionResource($this->find($row->id));
    }

    private function find(int $id): Collection
    {
        return Collection::withDetail()->find($id) ?? $this->fail(404, "Collection #{$id} not found");
    }
}
