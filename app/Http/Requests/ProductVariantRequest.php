<?php

namespace App\Http\Requests;

class ProductVariantRequest extends JsonRequest
{
    public function rules(): array
    {
        return ['color_set_id' => ['required', 'integer:strict', 'exists:color_sets,id']];
    }
}
