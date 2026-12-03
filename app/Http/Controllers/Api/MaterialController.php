<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MaterialResource;
use App\Models\Material;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** What a piece is made of. A lookup the owners maintain themselves. */
class MaterialController extends Controller
{
    private const RULES = ['name' => ['required', 'string', 'max:100']];

    /** List materials, searched by name with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, Material::query()->orderBy('id'), 'materials', MaterialResource::class);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->payload($request, self::RULES);

        return (new MaterialResource(Material::create($data)))->response()->setStatusCode(201);
    }

    public function show(Material $material): MaterialResource
    {
        return new MaterialResource($material);
    }

    public function update(Request $request, Material $material): MaterialResource
    {
        $material->update($this->payload($request, self::RULES));

        return new MaterialResource($material);
    }

    /** The pieces made of it keep existing, and keep any other materials. */
    public function destroy(Material $material): MaterialResource
    {
        $material->delete();

        return new MaterialResource($material);
    }
}
