<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Deleting a piece took its views and enquiries with it, so cleaning up old
 * pieces read on the dashboard as traffic that never happened. The events now
 * outlive the piece and keep the name it had, to be listed as removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('storefront_events', function (Blueprint $table) {
            $table->string('product_name', 180)->nullable()->after('product_id');
            $table->dropForeign('fk_storefront_events_product');
        });

        DB::statement('UPDATE storefront_events e JOIN products p ON p.id = e.product_id SET e.product_name = p.name');

        Schema::table('storefront_events', function (Blueprint $table) {
            $table->foreign('product_id', 'fk_storefront_events_product')
                ->references('id')->on('products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('storefront_events', function (Blueprint $table) {
            $table->dropForeign('fk_storefront_events_product');
            $table->dropColumn('product_name');
            $table->foreign('product_id', 'fk_storefront_events_product')
                ->references('id')->on('products')->cascadeOnDelete();
        });
    }
};
