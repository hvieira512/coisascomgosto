<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\Paginates;
use App\Http\Controllers\Controller;
use App\Http\Requests\MaterialRequest;
use App\Http\Resources\MaterialResource;
use App\Models\Material;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** What a piece is made of. A lookup the owners maintain themselves. */
class MaterialController extends Controller
{
    use Paginates;

    /** List materials, searched by name with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, Material::query()->orderBy('id'), 'materials', MaterialResource::class);
    }

    public function store(MaterialRequest $request): JsonResponse
    {
        return (new MaterialResource(Material::create($request->validated())))->response()->setStatusCode(201);
    }

    public function show(Material $material): MaterialResource
    {
        return new MaterialResource($material);
    }

    public function update(MaterialRequest $request, Material $material): MaterialResource
    {
        $material->update($request->validated());

        return new MaterialResource($material);
    }

    /** The pieces made of it keep existing, and keep any other materials. */
    public function destroy(Material $material): MaterialResource
    {
        $material->delete();

        return new MaterialResource($material);
    }
}
