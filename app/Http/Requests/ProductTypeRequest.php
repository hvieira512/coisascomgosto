<?php

namespace App\Http\Requests;

class ProductTypeRequest extends JsonRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['sometimes', 'string', 'max:5000'],
            'icon' => ['sometimes', 'string', 'max:60'],
        ];
    }
}
