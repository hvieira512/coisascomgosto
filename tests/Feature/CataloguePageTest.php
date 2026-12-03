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
