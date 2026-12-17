<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\Paginates;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductTypeRequest;
use App\Http\Resources\ProductTypeResource;
use App\Models\ProductType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The family a piece belongs to. Each one reads with how many pieces it holds
 * and a photograph of one of them, so the dashboard need not fetch every product
 * to count.
 */
class ProductTypeController extends Controller
{
    use Paginates;

    /** List product types, searched by name with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, ProductType::withPieces()->orderBy('id'), 'product_types', ProductTypeResource::class,
            prepare: ProductType::attachCovers(...));
    }

    public function store(ProductTypeRequest $request): JsonResponse
    {
        $type = ProductType::create($request->validated())->refresh();
        ProductType::attachCovers([$type]);

        return (new ProductTypeResource($type))->response()->setStatusCode(201);
    }

    public function show(ProductType $productType): ProductTypeResource
    {
        return new ProductTypeResource($productType);
    }

    public function update(ProductTypeRequest $request, ProductType $productType): ProductTypeResource
    {
        $productType->update($request->replacement());

        return new ProductTypeResource($productType);
    }

    /**
     * Every piece must have a type, so one still in use has nowhere for its
     * pieces to land: move them first.
     */
    public function destroy(ProductType $productType): ProductTypeResource
    {
        if ($productType->pieces) {
            abort(409, $productType->pieces.($productType->pieces === 1 ? ' product still uses' : ' products still use').' this type. Move them to another type first.');
        }

        $productType->delete();

        return new ProductTypeResource($productType);
    }
}
