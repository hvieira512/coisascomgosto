<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Every other named table has had its name unique since the Flask schema;
 * products were checked in PHP only, so two requests could both find a name
 * free and both insert it. The unique index settles that, and replaces the
 * plain one, which it covers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_name');
            $table->unique('name', 'uq_products_name');
        });
    }
};
