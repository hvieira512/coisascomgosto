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
    public function upload(Request $request, int $product): JsonResponse
    {
        $this->findOr404(Product::class, $product, 'Product');
        $data = $request->validate([
            'variant_id' => ['required', 'integer', Rule::exists('product_variants', 'id')->where('product_id', $product)],
            'file' => ['required', 'file'],
            'alt' => ['sometimes', 'string', 'max:255'],
        ]);
        $url = Uploads::save($data['file']);

        $image = ProductImage::create([
            'product_id' => $product,
            'variant_id' => $data['variant_id'],
            'url' => $url,
            'alt' => $data['alt'] ?? null,
        ]);

        return (new ImageResource($image->refresh()))->response()->setStatusCode(201);
    }

    /** Marks it removed. The row and the file both stay until the sweep. */
    public function destroy(int $product, int $image): ImageResource
    {
        $row = ProductImage::where(['id' => $image, 'product_id' => $product])->first()
            ?? $this->fail(404, "Image #{$image} does not belong to product #{$product}");
        $row->delete();

        return new ImageResource($row);
    }
}
