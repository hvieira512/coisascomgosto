<?php

use Illuminate\Support\Facades\DB;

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

describe('respelling the collection facet', function () {
    beforeEach(function () {
        DB::table('storefront_events')->insert([
            ['kind' => 'filter', 'facet' => 'Colecção', 'facet_label' => 'Filigrana', 'created_at' => now()],
            ['kind' => 'filter', 'facet' => 'Tipo', 'facet_label' => 'Caixa', 'created_at' => now()],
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
