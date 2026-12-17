<?php

namespace App\Http\Requests;

class ColorRequest extends JsonRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:80'], 'hex' => ['sometimes', 'string', 'max:9']];
    }
}
