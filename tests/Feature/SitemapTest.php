<?php

use Illuminate\Support\Facades\File;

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

// The FrankenPHP image runs with short_open_tag on, which makes Blade read a
// literal "<?" as PHP and leave that line uncompiled; the test PHP has it off.
it('keeps a literal "<?" out of every Blade template', function () {
    $offenders = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($file) => str_contains($file->getContents(), '<?'))
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()->all();

    expect($offenders)->toBe([]);
});
