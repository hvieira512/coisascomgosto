<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Font Awesome was replaced by Lucide, and a type stores the name of the icon
 * drawn on its unphotographed pieces. An icon with no Lucide counterpart falls
 * back to the guess from the type's name.
 */
return new class extends Migration
{
    private const LUCIDE = [
        'fa-box' => 'box',
        'fa-box-archive' => 'archive',
        'fa-circle-dot' => 'circle-dot',
        'fa-heart' => 'heart',
        'fa-image' => 'image',
        'fa-circle-notch' => 'circle-dashed',
        'fa-gift' => 'gift',
        'fa-star' => 'star',
        'fa-wine-bottle' => 'bottle-wine',
        'fa-brush' => 'brush',
        'fa-scroll' => 'scroll',
        'fa-key' => 'key',
        'fa-magnet' => 'magnet',
        'fa-tag' => 'tag',
    ];

    public function up(): void
    {
        foreach (self::LUCIDE as $old => $new) {
            DB::table('product_types')->where('icon', $old)->update(['icon' => $new]);
        }

        DB::table('product_types')->where('icon', 'like', 'fa-%')->update(['icon' => null]);
    }

    public function down(): void
    {
        foreach (self::LUCIDE as $old => $new) {
            DB::table('product_types')->where('icon', $new)->update(['icon' => $old]);
        }
    }
};
