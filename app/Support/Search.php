<?php

namespace App\Support;

/** The one way a search box's words become a LIKE pattern. */
class Search
{
    /** "%100\%%" for "100%": searched for as typed, since % and _ are LIKE's wildcards. */
    public static function contains(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
    }
}
