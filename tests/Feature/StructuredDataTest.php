<?php

use App\Models\Contact;

/*
 * The JSON-LD a search engine reads: the shop on the home page, the piece on its own page.
 */

beforeEach(fn () => signIn());

/** Each JSON-LD block on the page, keyed by its @type. */
function structuredData(string $uri): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', test()->get($uri)->getContent(), $blocks);

    return collect($blocks[1])->map(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR))->keyBy('@type')->all();
}

it('describes the shop on the home page, with the contact details the owners filled in', function () {
    Contact::updateOrCreate(['id' => 1], [
        'address' => 'Rua de Cardielos, n. 222, Viana do Castelo',
        'whatsapp' => '939320334',
        'instagram_url' => 'https://www.instagram.com/coisascomgosto/',
        'facebook_url' => null,
    ]);

    ['Store' => $shop, 'WebSite' => $site] = structuredData('/');

    expect($site)->toBe(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'Coisas com Gosto', 'url' => 'http://localhost'])
        ->and($shop)->toMatchArray([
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

    ['Store' => $shop] = structuredData('/');

    expect($shop)->toHaveKeys(['@type', 'name', 'url', 'logo'])
        ->not->toHaveKeys(['address', 'telephone', 'email', 'hasMap', 'sameAs']);
});

// Shown in the result instead of /products/{id}. No Product: Google flags one without a price, and the price is asked for.
it('gives a piece only the trail from the home page through the catalogue', function () {
    $piece = makeProduct('Caixa Redonda');

    $blocks = structuredData("/products/{$piece['id']}");

    expect(array_keys($blocks))->toBe(['BreadcrumbList'])
        ->and($blocks['BreadcrumbList']['itemListElement'])->toBe([
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => 'http://localhost'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Peças', 'item' => 'http://localhost/products'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => 'Caixa Redonda', 'item' => "http://localhost/products/{$piece['id']}"],
        ]);
});

it('describes nothing on a piece that is gone', function () {
    expect(test()->get('/products/999999')->assertNotFound()->getContent())->not->toContain('application/ld+json');
});

it('keeps a closing script tag in a piece\'s name from ending the block', function () {
    $piece = makeProduct('Antes </script><b>depois</b>');

    ['BreadcrumbList' => $trail] = structuredData("/products/{$piece['id']}");

    expect($trail['itemListElement'][2]['name'])->toBe('Antes </script><b>depois</b>');
});
