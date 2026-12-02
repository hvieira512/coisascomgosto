<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Migrations that move rows rather than schema, run by hand against rows the
 * test lays down: the test database is already migrated past them.
 */

function dataMigration(string $name): object
{
    return require database_path("migrations/{$name}.php");
}

describe('drawing the bastidor as a flower', function () {
    beforeEach(function () {
        signIn();
        $this->hoop = makeProductType('Bastidor', icon: 'circle-dashed');
        $this->chosen = makeProductType('Moldura', icon: 'image');
        $this->guessed = makeProductType('Caixa');
    });

    $icons = fn () => DB::table('product_types')->orderBy('id')->pluck('icon', 'name')->all();

    it('moves only a type on the dashed circle', function () use ($icons) {
        dataMigration('2026_12_03_000000_draw_bastidor_as_a_flower')->up();

        expect($icons())->toBe(['Bastidor' => 'flower-2', 'Moldura' => 'image', 'Caixa' => null]);
    });

    it('moves it back on the way down', function () use ($icons) {
        $migration = dataMigration('2026_12_03_000000_draw_bastidor_as_a_flower');
        $migration->up();
        $migration->down();

        expect($icons())->toBe(['Bastidor' => 'circle-dashed', 'Moldura' => 'image', 'Caixa' => null]);
    });
});

// It reads and writes only `facet`; facet_label has since been replaced by facet_id.
describe('respelling the collection facet', function () {
    beforeEach(function () {
        DB::table('storefront_events')->insert([
            ['kind' => 'filter', 'facet' => 'Colecção', 'created_at' => now()],
            ['kind' => 'filter', 'facet' => 'Tipo', 'created_at' => now()],
        ]);
    });

    $facets = fn () => DB::table('storefront_events')->orderBy('id')->pluck('facet')->all();

    // Counted under the old spelling and the new, one filter would be listed twice.
    it('moves the filters counted under the old spelling', function () use ($facets) {
        dataMigration('2026_12_03_000001_respell_the_collection_facet')->up();

        expect($facets())->toBe(['Coleção', 'Tipo']);
    });

    it('moves them back on the way down', function () use ($facets) {
        $migration = dataMigration('2026_12_03_000001_respell_the_collection_facet');
        $migration->up();
        $migration->down();

        expect($facets())->toBe(['Colecção', 'Tipo']);
    });
});

// Counted under the group's label and the item's name, a rename split one
// filter in two. The DDL ends the test's transaction, so the rows are laid
// down after it and removed by hand.
describe('keying the filter events by id', function () {
    beforeEach(function () {
        $this->migration = dataMigration('2026_12_04_000002_key_filter_events_by_id');
        $this->migration->down();
        $this->collection = DB::table('collections')->insertGetId(['name' => 'Filigrana']);
        $this->type = DB::table('product_types')->insertGetId(['name' => 'Caixa']);
        $this->material = DB::table('materials')->insertGetId(['name' => 'Madeira']);
        DB::table('storefront_events')->insert([
            ['kind' => 'filter', 'facet' => 'Colecção', 'facet_label' => 'Filigrana'],
            ['kind' => 'filter', 'facet' => 'Coleção', 'facet_label' => 'Filigrana'],
            ['kind' => 'filter', 'facet' => 'Tipo', 'facet_label' => 'Caixa'],
            ['kind' => 'filter', 'facet' => 'Material', 'facet_label' => 'Madeira'],
            ['kind' => 'filter', 'facet' => 'Tipo', 'facet_label' => 'Renomeado'],
        ]);
    });

    afterEach(function () {
        if (! Schema::hasColumn('storefront_events', 'facet_id')) {
            $this->migration->up();
        }
        DB::table('storefront_events')->delete();
        DB::table('collections')->where('id', $this->collection)->delete();
        DB::table('product_types')->where('id', $this->type)->delete();
        DB::table('materials')->where('id', $this->material)->delete();
    });

    it('moves every spelling to the key and the id', function () {
        $this->migration->up();

        expect(DB::table('storefront_events')->orderBy('id')->get(['facet', 'facet_id'])->map(fn ($r) => [$r->facet, $r->facet_id])->all())->toBe([
            ['collection_id', $this->collection],
            ['collection_id', $this->collection],
            ['type_id', $this->type],
            ['material_id', $this->material],
            ['type_id', null],
        ]);
    });

    it('moves them back on the way down', function () {
        $this->migration->up();
        $this->migration->down();

        expect(DB::table('storefront_events')->orderBy('id')->get(['facet', 'facet_label'])->map(fn ($r) => [$r->facet, $r->facet_label])->all())->toBe([
            ['Coleção', 'Filigrana'],
            ['Coleção', 'Filigrana'],
            ['Tipo', 'Caixa'],
            ['Material', 'Madeira'],
            ['Tipo', null],
        ]);
    });
});
