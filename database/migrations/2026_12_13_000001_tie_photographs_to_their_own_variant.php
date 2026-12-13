<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A photograph names both its piece and its colour, so the database checks the
 * colour is that piece's: otherwise only the upload validation stood between a
 * photograph and another piece's colour.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->unique(['id', 'product_id'], 'uq_product_variants_id_product');
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->dropForeign('fk_product_images_variant');
            $table->foreign(['variant_id', 'product_id'], 'fk_product_images_variant')
                ->references(['id', 'product_id'])->on('product_variants')->cascadeOnDelete();
        });
    }
};
