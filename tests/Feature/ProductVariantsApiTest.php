<?php

beforeEach(fn () => signIn());

describe('variants', function () {
    it('lists all four', function () {
        $box = makeRoundBox();

        expect($this->getJson("/api/products/{$box['product']['id']}")->json('variants.*.color_set.name'))
            ->toBe(['White and Green', 'Red and White', 'Blue and White', 'White and Gray']);
    });

    it('nests the colours of each in order', function () {
        $box = makeRoundBox();

        $variants = collect($this->getJson("/api/products/{$box['product']['id']}/variants")->json('variants'));
        $first = $variants->firstWhere('color_set.name', 'White and Green');
        expect(array_column($first['color_set']['colors'], 'name'))->toBe(['White', 'Green']);
    });

    // A colour set may be gathered by several collections, and a variant has no
    // use for them: the storefront filters by the product's collections.
    it('names its colour set and nothing about collections', function () {
        $box = makeRoundBox();

        $set = $this->getJson("/api/products/{$box['product']['id']}/variants")->json('variants.0.color_set');
        expect($set['name'])->toBe('White and Green')
            ->and($set)->not->toHaveKey('collection')
            ->and($set)->not->toHaveKey('collections');
    });

    it('refuses the same colour set twice with 409', function () {
        $box = makeRoundBox();

        $this->postJson("/api/products/{$box['product']['id']}/variants", ['color_set_id' => $box['color_sets'][0]['id']])
            ->assertStatus(409);
    });

    it('answers 400 for an unknown colour set', function () {
        $product = makeProduct('Caixa');

        $this->postJson("/api/products/{$product['id']}/variants", ['color_set_id' => 9999])->assertStatus(400);
    });

    it('answers 404 for an unknown product', function () {
        $set = makeColorSet('White and Green');

        $this->getJson('/api/products/9999/variants')->assertNotFound();
        $this->postJson('/api/products/9999/variants', ['color_set_id' => $set['id']])->assertNotFound();
    });

    it('deletes only that variant', function () {
        $box = makeRoundBox();
        $id = $box['product']['id'];
        $variant = $this->getJson("/api/products/{$id}/variants")->json('variants.0');

        $this->deleteJson("/api/products/{$id}/variants/{$variant['id']}")->assertOk();

        $this->getJson("/api/products/{$id}/variants")->assertJsonCount(3, 'variants');
    });

    it('cannot delete a variant of another product', function () {
        $box = makeRoundBox();
        $other = makeProduct('Outra caixa');
        $variant = $this->getJson("/api/products/{$box['product']['id']}/variants")->json('variants.0');

        $this->deleteJson("/api/products/{$other['id']}/variants/{$variant['id']}")->assertNotFound();
    });

    // A set is shared: deleting it would take every piece's offer and photographs in it.
    it('keeps its colour set from being deleted', function () {
        $box = makeRoundBox();

        expect($this->deleteJson("/api/color-sets/{$box['color_sets'][0]['id']}")->assertStatus(409)->json('message'))
            ->toContain('1 product is');
        $this->getJson("/api/products/{$box['product']['id']}")->assertJsonCount(4, 'variants');
    });

    it('goes with the product', function () {
        $box = makeRoundBox();

        $this->deleteJson("/api/products/{$box['product']['id']}");

        $this->getJson("/api/products/{$box['product']['id']}/variants")->assertNotFound();
    });
});
