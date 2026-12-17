<?php

// The 404 bodies name what is missing, as they did before route model binding.

it('names the record that does not exist', function (string $path, string $message) {
    signIn();

    $this->getJson($path)->assertNotFound()->assertExactJson(['message' => $message]);
})->with([
    ['/api/products/9999', 'Product #9999 not found'],
    ['/api/color-sets/9999', 'Colour set #9999 not found'],
    ['/api/product-types/9999', 'Product type #9999 not found'],
    ['/api/colors/9999', 'Colour #9999 not found'],
    ['/api/collections/9999/color-sets', 'Collection #9999 not found'],
    ['/api/users/9999', 'User #9999 not found'],
    ['/api/materials/9999', 'Material #9999 not found'],
    ['/api/sizes/9999', 'Size #9999 not found'],
    ['/api/events/9999', 'Event #9999 not found'],
    ['/api/nowhere', 'Resource not found'],
    // The router's own 404, which no fallback catches, names the path; this does not.
    ['/api', 'Resource not found'],
]);

it('says which record another one does not belong to', function () {
    signIn();
    $piece = pieceWithVariant();
    $other = pieceWithVariant('Outra', 'Outro conjunto');
    $image = attachPhoto($other['product']['id'], $other['variant']['id']);
    $id = $piece['product']['id'];

    $this->deleteJson("/api/products/{$id}/variants/{$other['variant']['id']}")
        ->assertNotFound()->assertExactJson(['message' => "Variant #{$other['variant']['id']} does not belong to product #{$id}"]);
    $this->deleteJson("/api/products/{$id}/images/{$image['id']}")
        ->assertNotFound()->assertExactJson(['message' => "Image #{$image['id']} does not belong to product #{$id}"]);
});

it('asks who is calling before saying whether a record exists', function () {
    $this->getJson('/api/users/9999')->assertUnauthorized();
    $this->deleteJson('/api/products/9999')->assertUnauthorized();
});
