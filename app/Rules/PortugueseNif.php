<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nine digits whose last is the mod-11 check digit of the other eight.
 * public/static/js/dashboard/contacts.js mirrors this.
 */
class PortugueseNif implements ValidationRule
{
    public static function valid(string $nif): bool
    {
        if (! preg_match('/^\d{9}$/', $nif)) {
            return false;
        }
        $sum = 0;
        for ($i = 0; $i < 8; $i++) {
            $sum += (int) $nif[$i] * (9 - $i);
        }
        $check = 11 - $sum % 11;

        return (int) $nif[8] === ($check >= 10 ? 0 : $check);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::valid($value)) {
            $fail('The :attribute is not a valid Portuguese NIF.');
        }
    }
}
