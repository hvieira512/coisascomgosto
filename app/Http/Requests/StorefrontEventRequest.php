<?php

namespace App\Http\Requests;

use App\Http\Middleware\AuthenticateApi;
use App\Models\StorefrontEvent;
use Illuminate\Validation\Rule;

class StorefrontEventRequest extends JsonRequest
{
    // A crawler cannot set a header outside the CORS safelist, and a
    // cross-site form cannot set one at all. Checked before the body.
    public function authorize(): bool
    {
        return $this->hasHeader(AuthenticateApi::REQUIRED_HEADER);
    }

    protected function failedAuthorization(): never
    {
        abort(403, AuthenticateApi::REQUIRED_HEADER.' header required');
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', 'string', Rule::in(StorefrontEvent::KINDS)],
            'product_id' => ['sometimes', 'filled', 'integer:strict'],
            'variant_id' => ['sometimes', 'filled', 'integer:strict'],
            'size_id' => ['sometimes', 'filled', 'integer:strict'],
            'facet' => ['sometimes', 'string', Rule::in(array_keys(StorefrontEvent::FACETS))],
            'facet_id' => ['sometimes', 'filled', 'integer:strict'],
            'term' => ['sometimes', 'string'],
            'results' => ['sometimes', 'filled', 'integer:strict', 'max:2147483647'],
        ];
    }

    public function messages(): array
    {
        return ['kind.in' => 'kind must be one of: '.implode(', ', StorefrontEvent::KINDS).'.'];
    }
}
