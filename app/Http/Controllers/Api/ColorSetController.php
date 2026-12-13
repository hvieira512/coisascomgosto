<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ColorSetResource;
use App\Models\ColorSet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Named colour combinations pieces are offered in. Named once and shared, so the
 * name is unique across the catalogue and `collection_ids` is a list.
 */
class ColorSetController extends Controller
{
    private const RULES = [
        'name' => ['required', 'string', 'max:120'],
        'collection_ids' => ['sometimes', 'list'],
        'collection_ids.*' => ['integer:strict', 'exists:collections,id'],
        'color_ids' => ['present', 'list', 'min:1'],
        'color_ids.*' => ['integer:strict', 'exists:colors,id'],
    ];

    /** List colour sets, searched by name with ?q=, or only one collection's with ?collection_id=. */
    public function index(Request $request): array
    {
        $query = ColorSet::withDetail()->orderBy('color_sets.id');

        $collectionId = filter_var($request->query->get('collection_id'), FILTER_VALIDATE_INT, ['flags' => FILTER_NULL_ON_FAILURE]);
        if ($collectionId !== null) {
            $query->whereHas('collections', fn ($q) => $q->where('collections.id', $collectionId));
        }

        return $this->pageOf($request, $query, 'color_sets', ColorSetResource::class, ['color_sets.name']);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->payload($request, self::RULES);

        $set = DB::transaction(function () use ($data) {
            $set = ColorSet::create(['name' => $data['name']]);
            $set->setColors($data['color_ids']);
            $set->collections()->sync(array_unique($data['collection_ids'] ?? []));

            return $set;
        });

        return (new ColorSetResource($set->load(['colors', 'collections'])))->response()->setStatusCode(201);
    }

    public function show(ColorSet $colorSet): ColorSetResource
    {
        return new ColorSetResource($colorSet);
    }

    /** Replaces its name, colours and collections wholesale. */
    public function update(Request $request, ColorSet $colorSet): ColorSetResource
    {
        $data = $this->payload($request, self::RULES);

        DB::transaction(function () use ($colorSet, $data) {
            $colorSet->update(['name' => $data['name']]);
            $colorSet->setColors($data['color_ids']);
            $colorSet->collections()->sync(array_unique($data['collection_ids'] ?? []));
        });

        return new ColorSetResource($colorSet->load(['colors', 'collections']));
    }

    /**
     * Shared by several pieces, so one still offered has its pieces' photographs
     * hanging off it: take it off those pieces first.
     */
    public function destroy(ColorSet $colorSet): ColorSetResource
    {
        $pieces = $colorSet->variants()->count();
        if ($pieces) {
            $this->fail(409, $pieces.($pieces === 1 ? ' product is' : ' products are').' still offered in this colour set. Remove it from them first.');
        }

        $colorSet->delete();

        return new ColorSetResource($colorSet);
    }
}
