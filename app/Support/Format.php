<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/** How the rendered pages spell dates and social links. */
class Format
{
    /** "ago", "dez": the lowercase pt-PT abbreviation. */
    public static function shortMonth(CarbonInterface $date): string
    {
        return $date->locale('pt')->translatedFormat('M');
    }

    /**
     * The profile name out of a social URL: "coisascomgosto.vianadocastelo".
     * public/static/js/dashboard/contacts.js mirrors this so its preview agrees.
     */
    public static function socialHandle(?string $url): ?string
    {
        $handle = Str::afterLast(trim((string) parse_url((string) $url, PHP_URL_PATH), '/'), '/');

        return $handle !== '' ? $handle : $url;
    }
}
