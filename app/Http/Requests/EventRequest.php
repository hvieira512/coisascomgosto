<?php

namespace App\Http\Requests;

class EventRequest extends JsonRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'location' => ['sometimes', 'string', 'max:180'],
            'description' => ['sometimes', 'string', 'max:5000'],
            'starts_on' => ['required', 'string', 'date_format:Y-m-d'],
            'ends_on' => ['sometimes', 'filled', 'string', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'url' => ['sometimes', 'string', 'max:500', 'url:http,https'],
        ];
    }
}
