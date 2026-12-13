<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Colour sets and colours are shared, so a cascade from them reached far past
 * what the owner meant to delete: one set took the offers and photographs of
 * every piece in it, one colour could leave a set with none.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropForeign('fk_product_variants_color_set');
            $table->foreign('color_set_id', 'fk_product_variants_color_set')
                ->references('id')->on('color_sets')->restrictOnDelete();
        });

        Schema::table('color_set_colors', function (Blueprint $table) {
            $table->dropForeign('fk_color_set_colors_color');
            $table->foreign('color_id', 'fk_color_set_colors_color')
                ->references('id')->on('colors')->restrictOnDelete();
        });
    }
};
