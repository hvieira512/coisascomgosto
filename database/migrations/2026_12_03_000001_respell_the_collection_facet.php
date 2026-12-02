<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The catalogue records a filter under its label, and the label is now
 * "Coleção". The filters counted under the old spelling move with it, or the
 * dashboard would list the same filter twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('storefront_events')->where('facet', 'Colecção')->update(['facet' => 'Coleção']);
    }

    public function down(): void
    {
        DB::table('storefront_events')->where('facet', 'Coleção')->update(['facet' => 'Colecção']);
    }
};
