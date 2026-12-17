<?php

namespace App\Http\Requests;

class MaterialRequest extends JsonRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100']];
    }
}
