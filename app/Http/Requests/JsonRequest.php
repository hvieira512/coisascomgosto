<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A JSON body checked against rules(). Only the body: a query string never
 * fills a field. A field that is absent is fine unless the rule says `present`;
 * a field that is present must be the right type, null included.
 */
abstract class JsonRequest extends FormRequest
{
    public function validationData(): array
    {
        $data = $this->json()->all();

        // Laravel runs only `present`-like rules on a blank string, so a list
        // sent as "" would get past `list`. As null it does not.
        foreach ($this->rules() as $key => $keyRules) {
            if (in_array('list', $keyRules, true) && is_string($data[$key] ?? null) && trim($data[$key]) === '') {
                $data[$key] = null;
            }
        }

        return $data;
    }

    /** The body for a PUT that replaces the record: a field left out comes back null, so it is cleared. */
    public function replacement(): array
    {
        return array_merge(array_fill_keys(array_keys($this->rules()), null), $this->validated());
    }
}
