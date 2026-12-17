<?php

namespace App\Http\Requests;

/** `size_ids`, unlike `material_ids`, is left alone on a PUT that does not send it. */
class ProductRequest extends JsonRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'description' => ['present', 'string', 'max:5000'],
            'type_id' => ['required', 'integer:strict', 'exists:product_types,id'],
            'material_ids' => ['sometimes', 'list'],
            'material_ids.*' => ['integer:strict', 'exists:materials,id'],
            'size_ids' => ['sometimes', 'list'],
            'size_ids.*' => ['integer:strict', 'exists:sizes,id'],
            'default_size_id' => ['sometimes', 'filled', 'integer:strict', 'exists:sizes,id'],
        ];
    }
}
