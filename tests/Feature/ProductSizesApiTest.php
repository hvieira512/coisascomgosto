<?php

use Illuminate\Testing\TestResponse;

beforeEach(fn () => signIn());

function sizesPut(array $product, array $sizeIds): TestResponse
{
    return test()->putJson("/api/products/{$product['id']}", [
        'name' => $product['name'], 'description' => '', 'type_id' => $product['type']['id'], 'size_ids' => $sizeIds,
    ]);
}

describe('sizes', function () {
    it('takes a default size', function () {
        $product = makeProduct('Caixa', defaultSizeId: sizes()['Médio']['id']);

        $this->getJson("/api/products/{$product['id']}")->assertJsonPath('default_size.name', 'Médio');
    });

    it('needs no default size', function () {
        $product = makeProduct('Caixa');

        $this->getJson("/api/products/{$product['id']}")->assertJsonPath('default_size', null);
    });

    it('answers 400 for an unknown default size', function () {
        $material = makeMaterial('Madeira');

        $this->postJson('/api/products/', [
            'name' => 'Ghost', 'description' => 'd', 'type_id' => productType()['id'],
            'material_ids' => [$material['id']], 'default_size_id' => 9999,
        ])->assertStatus(400);
    });

    it('starts with none', function () {
        $product = makeProduct('Caixa');

        $this->getJson("/api/products/{$product['id']}")->assertJsonPath('sizes', []);
    });

    it('come off the products when deleted', function () {
        $sizes = sizes();
        $product = makeProduct('Caixa');
        sizesPut($product, [$sizes['Pequeno']['id'], $sizes['Médio']['id']]);

        $this->deleteJson("/api/sizes/{$sizes['Pequeno']['id']}");

        expect($this->getJson("/api/products/{$product['id']}")->json('sizes.*.name'))->toBe(['Médio']);
    });

    it('clear the default when it is deleted', function () {
        $sizes = sizes();
        $product = makeProduct('Caixa', defaultSizeId: $sizes['Médio']['id']);

        $this->deleteJson("/api/sizes/{$sizes['Médio']['id']}");

        $this->getJson("/api/products/{$product['id']}")->assertJsonPath('default_size', null);
    });

    // The editor saves a piece in one request: its sizes either land with the rest or nothing does.
    describe('saved with the piece', function () {
        it('are replaced by the product PUT', function () {
            $sizes = sizes();
            $product = makeProduct('Caixa');

            sizesPut($product, [$sizes['Grande']['id'], $sizes['Pequeno']['id']])
                ->assertOk()->assertJsonPath('sizes.*.name', ['Pequeno', 'Grande']);
        });

        it('are replaced, not appended', function () {
            $sizes = sizes();
            $product = makeProduct('Caixa');
            sizesPut($product, [$sizes['Pequeno']['id'], $sizes['Médio']['id']]);

            sizesPut($product, [$sizes['Grande']['id']])->assertJsonPath('sizes.*.name', ['Grande']);
        });

        it('are cleared by an empty list', function () {
            $sizes = sizes();
            $product = makeProduct('Caixa');
            sizesPut($product, [$sizes['Pequeno']['id']]);

            sizesPut($product, [])->assertJsonPath('sizes', []);
        });

        it('are left alone when the PUT does not mention them', function () {
            $sizes = sizes();
            $product = makeProduct('Caixa');
            sizesPut($product, [$sizes['Médio']['id']]);

            $this->putJson("/api/products/{$product['id']}", ['name' => 'Caixa Nova', 'description' => '', 'type_id' => $product['type']['id']])
                ->assertOk()->assertJsonPath('sizes.*.name', ['Médio']);
        });

        it('keep the rest of the piece unsaved when one is unknown', function () {
            $product = makeProduct('Caixa');

            $this->putJson("/api/products/{$product['id']}", [
                'name' => 'Caixa Nova', 'description' => '', 'type_id' => $product['type']['id'], 'size_ids' => [9999],
            ])->assertStatus(400);

            expect($this->getJson("/api/products/{$product['id']}")->json('name'))->toBe('Caixa');
        });

        it('can be given at creation', function () {
            $sizes = sizes();

            $this->postJson('/api/products/', [
                'name' => 'Caixa', 'description' => '', 'type_id' => productType()['id'], 'size_ids' => [$sizes['Médio']['id']],
            ])->assertCreated()->assertJsonPath('sizes.*.name', ['Médio']);
        });
    });
});
