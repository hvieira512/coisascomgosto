<?php

use Illuminate\Support\Facades\File;

// The catalogue is drawn by JS; a crawler reaches the pieces through the sitemap.

it('lists the public pages and every piece', function () {
    signIn();
    $box = makeProduct('Caixa Redonda');
    $frame = makeProduct('Moldura');

    $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
    $sitemap = simplexml_load_string($xml->getContent());
    $sitemap->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');

    expect(array_map('strval', $sitemap->xpath('//s:url/s:loc')))->toBe([
        'http://localhost',
        'http://localhost/products',
        'http://localhost/terms',
        'http://localhost/privacy',
        "http://localhost/products/{$box['id']}",
        "http://localhost/products/{$frame['id']}",
    ]);
});

// So the photographs reach image search, each under the piece it shows.
it('lists each piece\'s photographs under it, once each', function () {
    signIn();
    $box = makeProduct('Caixa Redonda');
    foreach (['Branco', 'Preto'] as $name) {
        $variant = makeVariant($box, makeColorSet($name));
        attachPhoto($box['id'], $variant['id'], "/static/img/caixa-{$name}.jpg");
    }
    $bare = makeProduct('Moldura');

    $sitemap = simplexml_load_string($this->get('/sitemap.xml')->getContent());
    $sitemap->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $sitemap->registerXPathNamespace('image', 'http://www.google.com/schemas/sitemap-image/1.1');
    $photos = fn (array $piece) => array_map('strval', $sitemap->xpath("//s:url[s:loc='http://localhost/products/{$piece['id']}']/image:image/image:loc"));

    expect($photos($box))->toBe(['http://localhost/static/img/caixa-Branco.jpg', 'http://localhost/static/img/caixa-Preto.jpg'])
        ->and($photos($bare))->toBe([]);
});

it('keeps crawlers out of the dashboard and points them at the sitemap', function () {
    $robots = file_get_contents(public_path('robots.txt'));

    expect($robots)->toContain("Disallow: /dashboard\n", "Disallow: /api\n", 'Sitemap: https://coisascomgosto.com/sitemap.xml');
});

// The FrankenPHP image runs with short_open_tag on, which makes Blade read a
// literal "<?" as PHP and leave that line uncompiled; the test PHP has it off.
it('keeps a literal "<?" out of every Blade template', function () {
    $offenders = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($file) => str_contains($file->getContents(), '<?'))
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()->all();

    expect($offenders)->toBe([]);
});
