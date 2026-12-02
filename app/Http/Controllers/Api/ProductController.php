<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The pieces. Variants and photographs are sub-resources; what a piece is made
 * of and the sizes it comes in are here, because they are facts about the piece
 * and a piece is saved once, in one transaction. `size_ids`, unlike
 * `material_ids`, is left alone when it is not sent.
 */
class ProductController extends Controller
{
    private const RULES = [
        'name' => ['required', 'string', 'max:180'],
        'description' => ['present', 'string', 'max:5000'],
        'type_id' => ['required', 'integer:strict', 'exists:product_types,id'],
        'material_ids' => ['sometimes', 'list'],
        'material_ids.*' => ['integer:strict', 'exists:materials,id'],
        'size_ids' => ['sometimes', 'list'],
        'size_ids.*' => ['integer:strict', 'exists:sizes,id'],
        'default_size_id' => ['sometimes', 'filled', 'integer:strict', 'exists:sizes,id'],
    ];

    /**
     * List products. `type_id`, `collection_id` and `material_id` may repeat
     * (several values read as OR); `photographed_first=1` is the storefront's
     * order.
     */
    #[QueryParameter('type_id', 'Only products of this type. Repeatable.', type: 'int')]
    #[QueryParameter('collection_id', 'Only products in this collection, reached through the colour sets it gathers. Repeatable.', type: 'int')]
    #[QueryParameter('material_id', 'Only products made of this material. Repeatable.', type: 'int')]
    #[QueryParameter('has_photos', 'Only products with a photograph (1), or with none (0).', type: 'bool')]
    #[QueryParameter('page', 'Page number, 1-based (default 1)', type: 'int')]
    #[QueryParameter('limit', 'Items per page, max 100 (default 10)', type: 'int')]
    public function index(Request $request): array
    {
        [$page, $limit, $offset] = $this->paging($request);

        $query = Product::query()->filtered(
            $request->query->get('q'),
            $this->idList($request, 'type_id'),
            $this->idList($request, 'collection_id'),
            $this->idList($request, 'material_id'),
        );
        // filter_var reads an absent value as false, so absence is checked first.
        if ($request->query->get('has_photos') !== null) {
            $query->photographed((bool) filter_var($request->query->get('has_photos'), FILTER_VALIDATE_BOOL));
        }
        $total = (clone $query)->count();

        if (filter_var($request->query->get('photographed_first'), FILTER_VALIDATE_INT)) {
            $query->photographedFirst();
        }
        $products = $query->orderBy('products.id')->offset($offset)->limit($limit)->with(Product::DETAIL)->get();
        Product::attachCollections($products);

        return [
            'products' => ProductResource::collection($products)->resolve($request),
            'pagination' => $this->envelope($total, $page, $limit),
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->payload($request, self::RULES);

        $product = DB::transaction(function () use ($data) {
            $product = Product::create($data);
            $product->materials()->sync(array_unique($data['material_ids'] ?? []));
            $product->sizes()->sync(array_unique($data['size_ids'] ?? []));

            return $product;
        });

        return (new ProductResource($this->find($product->id)))->response()->setStatusCode(201);
    }

    /**
     * How many products sit behind each filter option, for the catalogue's
     * sidebar and its collection tiles. Takes the list's filters, so the counts
     * can answer for one collection or for the filters already ticked.
     */
    #[QueryParameter('q', 'Only products whose name or type contains this.')]
    #[QueryParameter('type_id', 'Only products of this type. Repeatable.', type: 'int')]
    #[QueryParameter('collection_id', 'Only products in this collection. Repeatable.', type: 'int')]
    #[QueryParameter('material_id', 'Only products made of this material. Repeatable.', type: 'int')]
    public function facets(Request $request): array
    {
        return Product::facets(
            $request->query->get('q'),
            $this->idList($request, 'type_id'),
            $this->idList($request, 'collection_id'),
            $this->idList($request, 'material_id'),
        );
    }

    public function show(int $product): ProductResource
    {
        return new ProductResource($this->find($product));
    }

    public function update(Request $request, int $product): ProductResource
    {
        $data = $this->payload($request, self::RULES);
        $row = $this->findOr404(Product::class, $product, 'Product');

        DB::transaction(function () use ($row, $data) {
            $row->update([
                'type_id' => $data['type_id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'default_size_id' => $data['default_size_id'] ?? null,
            ]);
            $row->materials()->sync(array_unique($data['material_ids'] ?? []));
            if (array_key_exists('size_ids', $data)) {
                $row->sizes()->sync(array_unique($data['size_ids']));
            }
        });

        return new ProductResource($this->find($row->id));
    }

    public function destroy(int $product): ProductResource
    {
        $row = $this->find($product);
        $row->delete();

        return new ProductResource($row);
    }

    private function find(int $id): Product
    {
        return (Product::find($id) ?? $this->fail(404, "Product #{$id} not found"))->loadDetail();
    }
}
