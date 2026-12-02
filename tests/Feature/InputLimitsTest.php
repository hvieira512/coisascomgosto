<?php

/*
 * Text longer than its column used to reach MySQL, which refused it, and the
 * caller got a 500. Every such field is now checked first, and answered 400.
 */

beforeEach(fn () => signIn());

it('refuses text longer than its column with 400', function (string $uri, array $payload) {
    $this->postJson($uri, $payload)->assertStatus(400)->assertJsonPath('message', 'Input payload validation failed');
})->with([
    'material name' => ['/api/materials/', ['name' => str_repeat('a', 101)]],
    'colour name' => ['/api/colors/', ['name' => str_repeat('a', 81)]],
    'colour hex' => ['/api/colors/', ['name' => 'Azul', 'hex' => '#1234567890']],
    'size name' => ['/api/sizes/', ['name' => str_repeat('a', 41)]],
    'collection name' => ['/api/collections/', ['name' => str_repeat('a', 121)]],
    'type icon' => ['/api/product-types/', ['name' => 'Caixa', 'icon' => str_repeat('a', 61)]],
    'colour set name' => fn () => ['/api/color-sets/', ['name' => str_repeat('a', 121), 'color_ids' => [makeColor()['id']]]],
    'event location' => ['/api/events/', ['name' => 'Feira', 'starts_on' => '2026-01-01', 'location' => str_repeat('a', 181)]],
]);

it('refuses a product name longer than its column', function () {
    $this->postJson('/api/products/', ['name' => str_repeat('a', 181), 'description' => '', 'type_id' => productType()['id']])
        ->assertStatus(400);
});

it('refuses a contact field longer than its column', function () {
    $this->putJson('/api/contacts/', ['whatsapp' => str_repeat('9', 41)])->assertStatus(400);
});

it('refuses an event date that is not one', function (string $field) {
    $this->postJson('/api/events/', ['name' => 'Feira', 'starts_on' => '2026-01-01', $field => '30 de Fevereiro'])
        ->assertStatus(400);
})->with(['starts_on', 'ends_on']);

// Public, so anyone could have filled the error log through it.
it('refuses an over-long facet from a visitor with 400', function () {
    $this->app['auth']->forgetGuards();

    $this->withHeader('X-Requested-With', 'fetch')
        ->postJson('/api/storefront-events', ['kind' => 'filter', 'facet' => str_repeat('f', 21), 'facet_label' => 'Caixa'])
        ->assertStatus(400);
});

// The columns are INT; a count past its range was a 500 for anyone to cause.
it('refuses a result count past the column from a visitor with 400', function () {
    $this->app['auth']->forgetGuards();

    $this->withHeader('X-Requested-With', 'fetch')
        ->postJson('/api/storefront-events', ['kind' => 'search', 'term' => 'caixa', 'results' => 2147483648])
        ->assertStatus(400);
});

it('refuses an image position past the column', function () {
    $product = makeProduct();
    $variant = makeVariant($product);

    $this->postJson("/api/products/{$product['id']}/images", ['url' => '/a.jpg', 'variant_id' => $variant['id'], 'position' => 2147483648])
        ->assertStatus(400);
});

it('refuses an over-long alt text on an upload', function () {
    $product = makeProduct();
    $variant = makeVariant($product);

    $this->post("/api/products/{$product['id']}/images/upload", ['file' => photo(), 'variant_id' => $variant['id'], 'alt' => str_repeat('a', 256)])
        ->assertStatus(400);
});

// Each of these reached typed code unchecked and answered 500.
describe('malformed input', function () {
    it('answers 400 to a query parameter sent as an array', function (string $uri) {
        $this->getJson($uri)->assertStatus(400);
    })->with(['/api/products?q[]=x', '/api/products/facets?q[]=x', '/api/materials?q[]=x', '/api/products?page[]=1', '/api/products?has_photos[]=1']);

    it('answers 404 to an id too long to be one', function (string $uri) {
        $this->get($uri)->assertNotFound();
    })->with(['/api/products/99999999999999999999', '/products/99999999999999999999', '/api/materials/99999999999999999999']);

    it('refuses a blank name', function (string $uri, array $payload) {
        $this->postJson($uri, $payload)->assertStatus(400);
    })->with([
        'material' => ['/api/materials/', ['name' => '  ']],
        'colour' => ['/api/colors/', ['name' => '']],
        'size' => ['/api/sizes/', ['name' => ' ']],
        'collection' => ['/api/collections/', ['name' => ' ']],
        'type' => ['/api/product-types/', ['name' => ' ']],
        'colour set' => fn () => ['/api/color-sets/', ['name' => ' ', 'color_ids' => [makeColor()['id']]]],
        'event' => ['/api/events/', ['name' => ' ', 'starts_on' => '2026-01-01']],
        'event date' => ['/api/events/', ['name' => 'Feira', 'starts_on' => '']],
    ]);

    it('refuses a list or a number sent as a blank string', function (string $uri, array $payload) {
        $this->postJson($uri, $payload)->assertStatus(400);
    })->with([
        'colour ids' => ['/api/color-sets/', ['name' => 'Azul e branco', 'color_ids' => '']],
        'collection ids' => fn () => ['/api/color-sets/', ['name' => 'Azul e branco', 'color_ids' => [makeColor()['id']], 'collection_ids' => ' ']],
        'size position' => ['/api/sizes/', ['name' => 'XL', 'position' => '']],
        'event end' => ['/api/events/', ['name' => 'Feira', 'starts_on' => '2026-01-01', 'ends_on' => '']],
    ]);

    it('refuses a description longer than 5000 characters', function (string $uri, array $payload) {
        $this->postJson($uri, $payload + ['description' => str_repeat('a', 5001)])->assertStatus(400);
    })->with([
        'product' => fn () => ['/api/products/', ['name' => 'Caixa', 'type_id' => productType()['id']]],
        'type' => ['/api/product-types/', ['name' => 'Caixa']],
        'collection' => ['/api/collections/', ['name' => 'Filigrana']],
        'event' => ['/api/events/', ['name' => 'Feira', 'starts_on' => '2026-01-01']],
    ]);

    it('refuses a colour set with no colours', function () {
        $this->postJson('/api/color-sets/', ['name' => 'Nenhuma', 'color_ids' => []])
            ->assertStatus(400)->assertJsonValidationErrors('color_ids');
    });

    it('refuses an event that ends before it starts', function () {
        $this->postJson('/api/events/', ['name' => 'Feira', 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-01'])
            ->assertStatus(400)->assertJsonValidationErrors('ends_on');
    });

    it('refuses an upload with the file or the alt text sent as a list', function (array $fields) {
        $product = makeProduct();
        $variant = makeVariant($product);

        $this->post("/api/products/{$product['id']}/images/upload", ['variant_id' => $variant['id']] + $fields, ['Accept' => 'application/json'])
            ->assertStatus(400);
    })->with([
        'file' => fn () => ['file' => [photo()]],
        'alt' => fn () => ['file' => photo(), 'alt' => ['x']],
    ]);

    it('refuses a collection cover sent as a list', function () {
        $collection = makeCollection();

        $this->post("/api/collections/{$collection['id']}/cover", ['file' => [photo()]], ['Accept' => 'application/json'])
            ->assertStatus(400);
    });
});

// Drawn as hrefs and srcs on the public pages, where Blade escapes the HTML but not the scheme.
it('refuses a link that is not a web address', function (string $method, string $uri, array $payload) {
    $this->json($method, $uri, $payload)->assertStatus(400);
})->with([
    'facebook' => ['PUT', '/api/contacts/', ['facebook_url' => 'javascript:alert(document.domain)']],
    'instagram' => ['PUT', '/api/contacts/', ['instagram_url' => 'data:text/html,x']],
    'maps' => ['PUT', '/api/contacts/', ['maps_url' => 'javascript:alert(1)']],
    'event' => ['POST', '/api/events/', ['name' => 'Feira', 'starts_on' => '2026-01-01', 'url' => 'javascript:alert(1)']],
]);

it('refuses a photograph that is not served from /static/img/', function () {
    $product = makeProduct();
    $variant = makeVariant($product);

    $this->postJson("/api/products/{$product['id']}/images", ['url' => 'javascript:alert(1)', 'variant_id' => $variant['id']])
        ->assertStatus(400);
});
