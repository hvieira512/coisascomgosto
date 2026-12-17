<?php

namespace App\Http\Requests;

class CollectionRequest extends JsonRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['sometimes', 'string', 'max:5000'],
        ];
    }
}
