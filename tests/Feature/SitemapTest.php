<?php

// The catalogue is drawn by JS; a crawler reaches the pieces through the sitemap.

it('lists the public pages and every piece', function () {
    signIn();
    $box = makeProduct('Caixa Redonda');
    $frame = makeProduct('Moldura');

    $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
    $locs = (array) simplexml_load_string($xml->getContent())->xpath('//*[local-name()="loc"]');

    expect(array_map('strval', $locs))->toBe([
        'http://localhost',
        'http://localhost/products',
        'http://localhost/terms',
        'http://localhost/privacy',
        "http://localhost/products/{$box['id']}",
        "http://localhost/products/{$frame['id']}",
    ]);
});

it('keeps crawlers out of the dashboard and points them at the sitemap', function () {
    $robots = file_get_contents(public_path('robots.txt'));

    expect($robots)->toContain("Disallow: /dashboard\n", "Disallow: /api\n", 'Sitemap: https://coisascomgosto.pt/sitemap.xml');
});
