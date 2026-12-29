<?php

/*
 * The foreign keys are the only statement of what a delete takes with it: the
 * API deletes a row and lets them do the rest. These tests go around the models
 * on purpose, because a plain DELETE — the manual SQL session, the future
 * script — must behave the same.
 */

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Kept as data so a new relationship without a rule shows up as a missing row.
const REFERENTIAL_EXPECTED_RULES = [
    'products.type_id' => 'RESTRICT',
    'products.default_size_id' => 'SET NULL',
    // A colour set is shared: deleting a collection unlinks it and the set survives.
    'collection_color_sets.collection_id' => 'CASCADE',
    'collection_color_sets.color_set_id' => 'CASCADE',
    'color_set_colors.color_set_id' => 'CASCADE',
    'color_set_colors.color_id' => 'RESTRICT',
    'product_variants.product_id' => 'CASCADE',
    'product_variants.color_set_id' => 'RESTRICT',
    'product_images.product_id' => 'CASCADE',
    'product_images.variant_id' => 'CASCADE',
    'product_sizes.product_id' => 'CASCADE',
    'product_sizes.size_id' => 'CASCADE',
    'product_materials.product_id' => 'CASCADE',
    'product_materials.material_id' => 'CASCADE',
    'event_photos.event_id' => 'CASCADE',
    // Deleting a piece, a colour or a size does not take the views and
    // enquiries with it: they still happened.
    'storefront_events.product_id' => 'SET NULL',
    'storefront_events.variant_id' => 'SET NULL',
    'storefront_events.size_id' => 'SET NULL',
];

function referentialRules(): array
{
    return collect(DB::select(
        'SELECT rc.delete_rule AS rule_name, kcu.table_name AS tbl, kcu.column_name AS col
         FROM information_schema.referential_constraints rc
         JOIN information_schema.key_column_usage kcu
           ON kcu.constraint_name = rc.constraint_name
          AND kcu.constraint_schema = rc.constraint_schema
         WHERE rc.constraint_schema = DATABASE()'
    ))->mapWithKeys(fn ($row) => ["{$row->tbl}.{$row->col}" => $row->rule_name])->all();
}

beforeEach(fn () => signIn());

it('declares exactly the rules the models follow', function () {
    $actual = referentialRules();
    $expected = REFERENTIAL_EXPECTED_RULES;
    ksort($actual);
    ksort($expected);

    expect($actual)->toBe($expected);
});

it("refuses a photograph of another piece's colour", function () {
    $variant = pieceWithVariant()['variant'];
    $other = makeProduct('Outra caixa');

    DB::table('product_images')->insert(['product_id' => $other['id'], 'variant_id' => $variant['id'], 'url' => '/x.jpg']);
})->throws(QueryException::class);

describe('a colour set in use', function () {
    // The row put into use after the controller counted: still a 409, not a 500.
    it('answers 409 when the foreign key is what refuses', function () {
        $setId = pieceWithVariant()['variant']['color_set_id'];
        Route::delete('/api/_raw-color-set/{id}', fn (string $id) => DB::table('color_sets')->where('id', $id)->delete());

        $this->deleteJson("/api/_raw-color-set/{$setId}")->assertStatus(409);
    });
});

describe('a type in use', function () {
    it('is refused by the API with 409 and the count', function () {
        $type = makeProductType('Tipo em uso');
        makeProduct('Peça desse tipo', typeId: $type['id']);

        expect($this->deleteJson("/api/product-types/{$type['id']}")->assertStatus(409)->json('message'))->toContain('1');
    });

    it('still goes when unused', function () {
        $type = makeProductType('Tipo sem peças');

        $this->deleteJson("/api/product-types/{$type['id']}")->assertOk();
    });
});
