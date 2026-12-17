<?php

// The catalogue is drawn by JS; what the server sends has to hold its shape until then.

it('serves a page of card skeletons, so the footer does not jump when the pieces arrive', function () {
    $html = $this->get('/products')->assertOk()->getContent();

    expect(substr_count($html, 'product-skeleton'))->toBe(12);
});

it('preloads only modules that exist', function () {
    preg_match_all('/<link rel="modulepreload" href="([^"]+)">/', $this->get('/products')->getContent(), $links);

    expect($links[1])->not->toBeEmpty();
    foreach ($links[1] as $href) {
        expect(public_path($href))->toBeFile();
    }
});

// Fetched by the script once, at the cost of every list's counts and covers, to
// read a name and an id.
it('draws the filter options itself, each with its group and id', function () {
    signIn();
    $collection = makeCollection('Barra da Saia');
    $type = makeProductType('Caixa');
    $material = makeMaterial('Feltro & lã');

    $this->get('/products')->assertOk()
        ->assertSee('data-filter-group="collection_id" data-filter-value="'.$collection['id'].'"', false)
        ->assertSee('data-filter-group="type_id" data-filter-value="'.$type['id'].'"', false)
        ->assertSee('data-filter-label="Feltro &amp; lã"', false)
        ->assertSee('data-filter-value="'.$material['id'].'"', false);
});
