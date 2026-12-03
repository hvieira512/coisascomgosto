<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
    private const RULES = [
        'name' => ['required', 'string', 'max:120'],
        'description' => ['sometimes', 'string', 'max:5000'],
        'icon' => ['sometimes', 'string', 'max:60'],
    ];

    /** List product types, searched by name with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, ProductType::withPieces()->orderBy('id'), 'product_types', ProductTypeResource::class,
            prepare: ProductType::attachCovers(...));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->payload($request, self::RULES);

        $type = ProductType::create($data)->refresh();
        ProductType::attachCovers([$type]);

        return (new ProductTypeResource($type))->response()->setStatusCode(201);
    }

    public function show(ProductType $productType): ProductTypeResource
    {
        return new ProductTypeResource($productType);
    }

    public function update(Request $request, ProductType $productType): ProductTypeResource
    {
        $data = $this->payload($request, self::RULES);

        $productType->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
        ]);

        return new ProductTypeResource($productType);
    }

    /**
     * Every piece must have a type, so one still in use has nowhere for its
     * pieces to land: move them first.
     */
    public function destroy(ProductType $productType): ProductTypeResource
    {
        if ($productType->pieces) {
            $this->fail(409, $productType->pieces.($productType->pieces === 1 ? ' product still uses' : ' products still use').' this type. Move them to another type first.');
        }

        $productType->delete();

        return new ProductTypeResource($productType);
    }
}
