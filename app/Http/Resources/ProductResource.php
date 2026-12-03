<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Support\TypeIcons;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cover = $this->resource->coverVariant()?->images->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'type' => [
                'id' => $this->type->id,
                'name' => $this->type->name,
                'icon' => TypeIcons::for($this->type->icon, $this->type->name),
            ],
            'materials' => MaterialResource::collection($this->materials),
            'collections' => $this->resource->getRelation('collectionRefs'),
            'default_size' => $this->defaultSize ? new SizeResource($this->defaultSize) : null,
            'sizes' => SizeResource::collection($this->sizes),
            'variants' => VariantResource::collection($this->variants)->resolve($request),
            // The tile a listing shows.
            'primary_image' => $cover ? (new ImageResource($cover))->resolve($request) : null,
            'is_new' => $this->resource->isNew(),
        ];
    }
}
