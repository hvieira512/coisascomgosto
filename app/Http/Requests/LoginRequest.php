<?php

namespace App\Http\Requests;

/** A username alone is the login page's first question; the password comes second. */
class LoginRequest extends JsonRequest
{
    public function rules(): array
    {
        return [
            'username' => ['present', 'string'],
            'password' => ['sometimes', 'string'],
        ];
    }
}
