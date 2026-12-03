<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * A filter was recorded under the group's Portuguese label and the item's name,
 * so a copy edit or a rename split its count. It is now the group's query key
 * and the item's id, and the dashboard reads the names at the time it asks. A
 * row whose name no longer matches anything keeps a null id and is not shown.
 */
return new class extends Migration
{
    private const GROUPS = [
        'collection_id' => ['collections', ['Coleção', 'Colecção']],
        'type_id' => ['product_types', ['Tipo']],
        'material_id' => ['materials', ['Material']],
    ];

    public function up(): void
    {
        Schema::table('storefront_events', function (Blueprint $table) {
            $table->integer('facet_id')->nullable()->after('facet');
        });

        foreach (self::GROUPS as $key => [$table, $labels]) {
            DB::table('storefront_events as e')
                ->join("{$table} as t", 't.name', '=', 'e.facet_label')
                ->whereIn('e.facet', $labels)
                ->update(['e.facet_id' => DB::raw('t.id')]);
            DB::table('storefront_events')->whereIn('facet', $labels)->update(['facet' => $key]);
        }

        Schema::table('storefront_events', function (Blueprint $table) {
            $table->dropColumn('facet_label');
        });
    }

    public function down(): void
    {
        Schema::table('storefront_events', function (Blueprint $table) {
            $table->string('facet_label', 120)->nullable()->after('facet');
        });

        foreach (self::GROUPS as $key => [$table, $labels]) {
            DB::table('storefront_events as e')
                ->leftJoin("{$table} as t", 't.id', '=', 'e.facet_id')
                ->where('e.facet', $key)
                ->update(['e.facet_label' => DB::raw('t.name'), 'e.facet' => $labels[0]]);
        }

        Schema::table('storefront_events', function (Blueprint $table) {
            $table->dropColumn('facet_id');
        });
    }
};
