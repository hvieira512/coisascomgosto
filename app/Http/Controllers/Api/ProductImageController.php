<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductImageRequest;
use App\Http\Resources\ImageResource;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;

/**
 * Photographs of a piece. Every one belongs to a colour: a piece looks
 * different in each colourway.
 */
class ProductImageController extends Controller
{
    /** Upload a photograph and attach it to one of the piece's colours, after its others. */
    public function upload(ProductImageRequest $request, Product $product): JsonResponse
    {
        $data = $request->validated();
        $url = Uploads::save($data['file']);

        // After the colourway's other photographs: its first is the piece's cover,
        // and a new one must not take that place from it.
        $image = ProductImage::create([
            'product_id' => $product->id,
            'variant_id' => $data['variant_id'],
            'url' => $url,
            'alt' => $data['alt'] ?? null,
            'position' => (int) ProductImage::withTrashed()->where('variant_id', $data['variant_id'])->max('position') + 1,
        ]);

        return (new ImageResource($image->refresh()))->response()->setStatusCode(201);
    }

    /** Marks it removed. The row and the file both stay until the sweep. */
    public function destroy(Product $product, int $image): ImageResource
    {
        // Product has no images() for a scoped binding to use; the 404 reads the same.
        $row = ProductImage::where('product_id', $product->id)->findOrFail($image);
        $row->delete();

        return new ImageResource($row);
    }
}
