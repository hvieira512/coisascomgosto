<?php

use App\Models\Contact;

/*
 * The JSON-LD a search engine reads: the shop on the home page, the piece on its own page.
 */

beforeEach(fn () => signIn());

function structuredData(string $uri): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', test()->get($uri)->getContent(), $blocks);

    return array_map(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $blocks[1]);
}

it('describes the shop on the home page, with the contact details the owners filled in', function () {
    Contact::updateOrCreate(['id' => 1], [
        'address' => 'Rua de Cardielos, n. 222, Viana do Castelo',
        'whatsapp' => '939320334',
        'instagram_url' => 'https://www.instagram.com/coisascomgosto/',
        'facebook_url' => null,
    ]);

    [$shop] = structuredData('/');

    expect($shop)->toMatchArray([
        '@context' => 'https://schema.org',
        '@type' => 'Store',
        'name' => 'Coisas com Gosto',
        'url' => 'http://localhost',
        'telephone' => '939320334',
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Rua de Cardielos, n. 222, Viana do Castelo', 'addressCountry' => 'PT'],
        'sameAs' => ['https://www.instagram.com/coisascomgosto/'],
    ]);
});

it('leaves out of the shop what has not been filled in', function () {
    Contact::query()->delete();

    [$shop] = structuredData('/');

    expect($shop)->toHaveKeys(['@type', 'name', 'url', 'logo'])
        ->not->toHaveKeys(['address', 'telephone', 'email', 'hasMap', 'sameAs']);
});

it('describes a piece on its page, with no price, since it is asked for', function () {
    $piece = makeProduct('Caixa Redonda', 'Com a filigrana na tampa.', makeProductType('Caixa')['id'], [makeMaterial('Madeira')['id'], makeMaterial('Tecido')['id']]);
    $variant = makeVariant($piece);
    attachPhoto($piece['id'], $variant['id'], '/static/img/caixa.jpg');

    [$schema] = structuredData("/products/{$piece['id']}");

    expect($schema)->toMatchArray([
        '@type' => 'Product',
        'name' => 'Caixa Redonda',
        'description' => 'Com a filigrana na tampa.',
        'url' => "http://localhost/products/{$piece['id']}",
        'image' => ['http://localhost/static/img/caixa.jpg'],
        'brand' => ['@type' => 'Brand', 'name' => 'Coisas com Gosto'],
        'category' => 'Caixa',
        'material' => 'Madeira, Tecido',
    ])->not->toHaveKey('offers');
});

it('describes nothing on a piece that is gone', function () {
    expect(test()->get('/products/999999')->assertNotFound()->getContent())->not->toContain('application/ld+json');
});

it('keeps a closing script tag in a description from ending the block', function () {
    $piece = makeProduct('Caixa', 'Antes </script><b>depois</b>');

    [$schema] = structuredData("/products/{$piece['id']}");

    expect($schema['description'])->toBe('Antes </script><b>depois</b>');
});
