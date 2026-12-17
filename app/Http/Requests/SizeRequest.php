<?php

namespace App\Http\Requests;

class SizeRequest extends JsonRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:40'], 'position' => ['sometimes', 'filled', 'integer:strict', 'max:2147483647']];
    }
}
