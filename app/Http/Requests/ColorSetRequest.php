<?php

namespace App\Http\Requests;

class ColorSetRequest extends JsonRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'collection_ids' => ['sometimes', 'list'],
            'collection_ids.*' => ['integer:strict', 'exists:collections,id'],
            'color_ids' => ['present', 'list', 'min:1'],
            'color_ids.*' => ['integer:strict', 'exists:colors,id'],
        ];
    }
}
