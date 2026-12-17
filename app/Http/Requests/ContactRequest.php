<?php

namespace App\Http\Requests;

use App\Rules\PortugueseNif;

/** The shop's details. Every field is optional. */
class ContactRequest extends JsonRequest
{
    // Each field and the length of its column.
    private const FIELDS = ['seller_name' => 120, 'seller_nif' => 9, 'address' => 255, 'email' => 190, 'second_email' => 190, 'whatsapp' => 40, 'maps_url' => 500, 'facebook_url' => 500, 'instagram_url' => 500];

    public function rules(): array
    {
        $rules = array_map(fn ($length) => ['sometimes', 'string', "max:{$length}"], self::FIELDS);
        $rules['seller_nif'][] = new PortugueseNif;
        // Drawn as links on every page, so nothing but a web address.
        foreach (['maps_url', 'facebook_url', 'instagram_url'] as $link) {
            $rules[$link][] = 'url:http,https';
        }

        return $rules;
    }
}
