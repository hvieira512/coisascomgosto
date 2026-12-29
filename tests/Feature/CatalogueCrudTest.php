<?php

/*
 * What the catalogue resources share: the same round trip, one handler for a
 * taken name (App\Exceptions\ApiExceptions), and a 400 for an id that points
 * at nothing.
 */

beforeEach(fn () => signIn());

/** The fields the response echoes back; ids come back nested instead. */
function crudEchoed(array $payload): array
{
    return array_filter($payload, fn ($key) => ! str_ends_with($key, '_id') && ! str_ends_with($key, '_ids'), ARRAY_FILTER_USE_KEY);
}

it('creates, reads, updates and deletes', function (string $uri, array $create, array $update) {
    $id = $this->postJson($uri, $create)->assertCreated()->assertJson(crudEchoed($create))->json('id');

    $this->getJson("{$uri}{$id}")->assertOk()->assertJson(crudEchoed($create));
    $this->putJson("{$uri}{$id}", $update)->assertOk()->assertJson(crudEchoed($update));
    $this->getJson("{$uri}{$id}")->assertJson(crudEchoed($update));
    $this->deleteJson("{$uri}{$id}")->assertOk();
    $this->getJson("{$uri}{$id}")->assertNotFound();
})->with([
    'material' => ['/api/materials/', ['name' => 'Madeira'], ['name' => 'Madeira Frias']],
    'colour' => ['/api/colors/', ['name' => 'White', 'hex' => '#FFFFFF'], ['name' => 'Branco', 'hex' => '#FAFAFA']],
    'collection' => ['/api/collections/', ['name' => 'Barra da Saia', 'description' => 'Regional'], ['name' => 'Renamed', 'description' => 'Outra']],
    'type' => ['/api/product-types/', ['name' => 'Caixa'], ['name' => 'Moldura']],
    'event' => ['/api/events/', ['name' => 'Mostra de Artesanato', 'starts_on' => '2025-08-12', 'location' => 'Viana do Castelo'],
        ['name' => 'Nome novo', 'starts_on' => '2025-01-01']],
    'product' => fn () => ['/api/products/',
        ['name' => 'Vinho', 'description' => 'Tinto', 'type_id' => productType()['id'], 'material_ids' => [makeMaterial()['id']]],
        ['name' => 'Bolo', 'description' => 'Doce', 'type_id' => productType()['id'], 'material_ids' => []]],
]);

it('refuses a name already taken with 409', function (string $method, string $uri, array $payload) {
    $this->json($method, $uri, $payload)->assertStatus(409);
})->with([
    'a new material' => function () {
        makeMaterial('Madeira');

        return ['POST', '/api/materials/', ['name' => 'Madeira']];
    },
    // Not scoped to a collection: two collections each with their own "White
    // and Green" was the old shape, and it made the same combination twice.
    'a colour set from another collection' => function () {
        $white = makeColor('White');
        makeColorSet('White and Green', [$white['id']], [makeCollection('First')['id']]);

        return ['POST', '/api/color-sets/', ['name' => 'White and Green', 'color_ids' => [$white['id']], 'collection_ids' => [makeCollection('Second')['id']]]];
    },
    'a product renamed onto another' => function () {
        makeProduct('Vinho');
        $other = makeProduct('Cerveja');

        return ['PUT', "/api/products/{$other['id']}", ['name' => 'Vinho', 'description' => 'd', 'type_id' => productType()['id'], 'material_ids' => []]];
    },
]);

it('answers 400 for an id that points at nothing', function (string $uri, array $payload) {
    $this->postJson($uri, $payload)->assertStatus(400);
})->with([
    'a colour of a colour set' => ['/api/color-sets/', ['name' => 'Ghost', 'color_ids' => [9999]]],
    'a collection of a colour set' => fn () => ['/api/color-sets/', ['name' => 'X', 'color_ids' => [makeColor()['id']], 'collection_ids' => [9999]]],
    'the colour set of a variant' => fn () => ['/api/products/'.makeProduct('Caixa')['id'].'/variants', ['color_set_id' => 9999]],
    'a material of a product' => fn () => ['/api/products/', ['name' => 'Vinho', 'description' => 'Tinto', 'type_id' => productType()['id'], 'material_ids' => [9999]]],
    'the type of a product' => ['/api/products/', ['name' => 'Ghost', 'description' => 'd', 'type_id' => 9999]],
    'the default size of a product' => fn () => ['/api/products/', ['name' => 'Ghost', 'description' => 'd', 'type_id' => productType()['id'], 'default_size_id' => 9999]],
]);
