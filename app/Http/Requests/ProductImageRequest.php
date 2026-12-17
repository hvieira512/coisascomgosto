<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A photograph of a piece, for one of that piece's own colours. */
class ProductImageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'variant_id' => ['required', 'integer', Rule::exists('product_variants', 'id')->where('product_id', $this->route('product')?->id)],
            'file' => ['required', 'file'],
            'alt' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
