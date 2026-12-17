<?php

namespace App\Http\Requests;

/** Which colour sets a collection gathers, all of them at once. */
class CollectionColorSetsRequest extends JsonRequest
{
    public function rules(): array
    {
        return [
            'color_set_ids' => ['present', 'list'],
            'color_set_ids.*' => ['integer:strict', 'exists:color_sets,id'],
        ];
    }
}
