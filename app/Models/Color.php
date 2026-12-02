<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Color extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'hex'];

    /** The hex as "#rrggbb", or null: the owners may type anything, and it lands in a style attribute. */
    public function cssHex(): ?string
    {
        return preg_match('/^#?([0-9a-f]{6})$/i', trim((string) $this->hex), $match) ? "#{$match[1]}" : null;
    }
}
