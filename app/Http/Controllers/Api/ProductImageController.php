<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ImageResource;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Photographs of a piece. Every one belongs to a colour: a piece looks
 * different in each colourway.
 */
class ProductImageController extends Controller
{
    /** Upload a photograph and attach it to one of the piece's colours. */
    public function upload(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', Rule::exists('product_variants', 'id')->where('product_id', $product->id)],
            'file' => ['required', 'file'],
            'alt' => ['sometimes', 'string', 'max:255'],
        ]);
        $url = Uploads::save($data['file']);

        $image = ProductImage::create([
            'product_id' => $product->id,
            'variant_id' => $data['variant_id'],
            'url' => $url,
            'alt' => $data['alt'] ?? null,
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
