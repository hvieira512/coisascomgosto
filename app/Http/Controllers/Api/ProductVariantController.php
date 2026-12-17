<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductVariantRequest;
use App\Http\Resources\VariantResource;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;

/** The colour sets a piece is offered in. */
class ProductVariantController extends Controller
{
    public function index(Product $product): array
    {
        $variants = $product->variants()->orderBy('id')->with(['colorSet.colors', 'images'])->get();

        return ['variants' => VariantResource::collection($variants)->resolve()];
    }

    /** Offer this piece in another colour set. */
    public function store(ProductVariantRequest $request, Product $product): JsonResponse
    {
        $setId = $request->validated('color_set_id');

        if ($product->variants()->where('color_set_id', $setId)->exists()) {
            abort(409, "Product #{$product->id} already has a variant in colour set #{$setId}.");
        }

        $variant = $product->variants()->create(['color_set_id' => $setId]);

        return (new VariantResource($variant->load(['colorSet.colors', 'images'])))->response()->setStatusCode(201);
    }

    /**
     * Stop offering this piece in one colour set. The rows of that colour's
     * photographs go with it; the files stay until the sweep.
     */
    public function destroy(Product $product, ProductVariant $variant): VariantResource
    {
        $variant->load(['colorSet.colors', 'images'])->delete();

        return new VariantResource($variant);
    }
}
