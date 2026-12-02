<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Hugo chose the flower for the embroidery hoop: the dashed circle read as
 * "loading". Only a type still on the dashed circle moves, so an icon the
 * owners picked themselves stays.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('product_types')->where('icon', 'circle-dashed')->update(['icon' => 'flower-2']);
    }

    public function down(): void
    {
        DB::table('product_types')->where('icon', 'flower-2')->update(['icon' => 'circle-dashed']);
    }
};
