<?php

use Illuminate\Support\Facades\DB;

beforeEach(fn () => signIn());

describe('listing', function () {
    it('lists what was created', function () {
        makeMaterial('Madeira');
        makeMaterial('Tecido');

        $body = $this->getJson('/api/materials/')->json();
        expect(array_column($body['materials'], 'name'))->toBe(['Madeira', 'Tecido'])
            ->and($body['pagination']['total'])->toBe(2);
    });

    it('searches by part of the name, and the total counts the matches', function () {
        foreach (['Madeira', 'Tecido', 'Cortiça'] as $name) {
            makeMaterial($name);
        }

        expect($this->getJson('/api/materials/?q=adei')->json('materials.*.name'))->toBe(['Madeira'])
            ->and($this->getJson('/api/materials/?q=Cort')->json('pagination.total'))->toBe(1);
    });

});

describe('creating', function () {
    // The collation ignores case, accents and trailing spaces: see bootstrap/app.php.
    it('counts a name that differs only in case, accents or trailing spaces as taken', function (string $name) {
        makeMaterial('Madeira');

        $this->postJson('/api/materials/', ['name' => $name])->assertStatus(409);
    })->with(['madeira', 'MADEIRA', 'Madéira', 'Madeira ']);

    it('refuses a missing name with 400', function () {
        $this->postJson('/api/materials/', [])->assertStatus(400);
    });
});

describe('updating', function () {
    it('lets a material keep its own name', function () {
        $made = makeMaterial('Madeira');

        $this->putJson("/api/materials/{$made['id']}", ['name' => 'Madeira'])->assertOk();
    });
});

describe('deleting', function () {
    // A material is descriptive, not structural: a piece does not stop existing
    // because the owners tidied the material list.
    it('keeps the pieces made of it', function () {
        $material = makeMaterial('Madeira');
        $product = makeProduct('Vinho', materialIds: [$material['id']]);

        $this->deleteJson("/api/materials/{$material['id']}")->assertOk();

        $this->getJson("/api/products/{$product['id']}")
            ->assertJsonPath('name', 'Vinho')
            ->assertJsonPath('materials', []);
        expect(DB::table('product_materials')->where('product_id', $product['id'])->exists())->toBeFalse();
    });

    it('leaves a piece its other materials', function () {
        $wood = makeMaterial('Madeira');
        $paste = makeMaterial('Pasta de modelar');
        $product = makeProduct('Manel e Maria', materialIds: [$wood['id'], $paste['id']]);

        $this->deleteJson("/api/materials/{$paste['id']}");

        expect($this->getJson("/api/products/{$product['id']}")->json('materials.*.name'))->toBe(['Madeira']);
    });
});

describe('materials', function () {
    it('ignores a blank search', function (string $blank) {
        makeMaterial('Madeira');

        expect($this->getJson("/api/materials/?q={$blank}")->json('pagination.total'))->toBe(1);
    })->with(['', '%20%20%20']);
});
