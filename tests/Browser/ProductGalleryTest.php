<?php

/*
 * The product page's gallery. Every photograph belongs to a colour; a colour
 * with none draws its placeholder rather than borrowing another's.
 */

beforeEach(fn () => signIn());

function galleryUpload(array $product, array $variant, string $name = 'foto.jpg'): void
{
    test()->post("/api/products/{$product['id']}/images/upload", ['file' => photo($name), 'variant_id' => (string) $variant['id']])
        ->assertCreated();
}

function galleryOption(string $title): string
{
    return ".variant-option[title=\"{$title}\"]";
}

/** Which photograph the carousel has come to rest on, once it is no longer sliding. */
const GALLERY_SHOWING = "(() => { const items = [...document.querySelectorAll('#stage-track .carousel-item')]; return document.querySelector('.carousel-item-next, .carousel-item-prev') ? -1 : items.findIndex((item) => item.classList.contains('active')); })()";

function galleryOpen(array $product, int $width = 1280, int $height = 1000)
{
    $page = visit("/products/{$product['id']}")->resize($width, $height);
    waitUntil($page, "document.querySelector('#thumb-strip .strip-thumb') !== null");

    return $page;
}

// Every angle of one colour: the strip, the arrows, the counter and the lightbox all walk the same four.
describe('a colour photographed from four angles', function () {
    beforeEach(function () {
        $this->piece = makeProduct('Moldura Filigrana');
        $white = makeColor('Branco', '#FFFFFF');
        $four = makeVariant($this->piece, makeColorSet('Preto e Dourado', [$white['id']]));
        $one = makeVariant($this->piece, makeColorSet('Branco e Prateado', [$white['id']]));
        makeVariant($this->piece, makeColorSet('Verde e Dourado', [$white['id']]));
        foreach (range(1, 4) as $n) {
            galleryUpload($this->piece, $four, "angulo-{$n}.jpg");
        }
        galleryUpload($this->piece, $one);
    });

    it('steps through all four by thumbnail and arrow', function () {
        $page = galleryOpen($this->piece);
        $page->assertCount('.strip-thumb', 4)->assertSeeIn('#stage-counter', '1 / 4');

        $page->click('.strip-thumb >> nth=2');
        $page->assertSeeIn('#stage-counter', '3 / 4');
        waitUntil($page, GALLERY_SHOWING.' === 2');

        $page->click('[data-bs-slide=next]');
        $page->assertSeeIn('#stage-counter', '4 / 4');
        waitUntil($page, GALLERY_SHOWING.' === 3');
        // Past the last, round to the first, and back.
        $page->click('[data-bs-slide=next]');
        $page->assertSeeIn('#stage-counter', '1 / 4');
        waitUntil($page, GALLERY_SHOWING.' === 0');
        $page->click('[data-bs-slide=prev]');
        $page->assertSeeIn('#stage-counter', '4 / 4');
        waitUntil($page, GALLERY_SHOWING.' === 3');
        $page->assertNoJavaScriptErrors();
    });

    it('turns the photograph with the arrow keys', function () {
        $page = galleryOpen($this->piece);
        $page->keys('#gallery-stage', 'ArrowLeft');
        waitUntil($page, GALLERY_SHOWING.' === 3');
        $page->assertSeeIn('#stage-counter', '4 / 4');

        $page->keys('#gallery-stage', 'ArrowRight');
        waitUntil($page, GALLERY_SHOWING.' === 0');
        $page->assertSeeIn('#stage-counter', '1 / 4');
    });

    // The arrows sit inside the stage, and its Enter used to open the lightbox over the arrow's own click.
    it('turns the photograph with Enter on an arrow without opening it', function () {
        $page = galleryOpen($this->piece);
        $page->keys('[data-bs-slide=next]', 'Enter');
        $page->wait(1);

        $page->assertSeeIn('#stage-counter', '2 / 4')->assertMissing('.pswp');
    });

    it('moves the counter and the dots with the photograph on a phone', function () {
        $page = galleryOpen($this->piece, 390, 844);
        $page->click('[data-bs-slide=next]');

        waitUntil($page, GALLERY_SHOWING.' === 1');
        $page->assertSeeIn('#stage-counter', '2 / 4');
        expect($page->script("[...document.querySelectorAll('.strip-thumb')].map((dot) => dot.classList.contains('active'))"))
            ->toBe([false, true, false, false]);

        $page->click('.carousel-item.active');
        waitUntil($page, "document.querySelector('.pswp__counter')?.textContent.replace(/\\s/g, '') === '2/4'");
        $page->assertNoJavaScriptErrors();
    });

    // The lightbox takes a moment to open, and a second tap in it stacked a second one.
    it('opens one lightbox for two quick taps, and opens again once closed', function () {
        $page = galleryOpen($this->piece);
        $tap = "document.querySelector('.carousel-item img').click()";
        $page->script($tap);
        $page->script($tap);
        waitUntil($page, "document.querySelector('.pswp--open') !== null");
        $page->wait(0.5);
        expect($page->script("document.querySelectorAll('.pswp').length"))->toBe(1);

        $page->keys('.pswp', 'Escape');
        waitUntil($page, "document.querySelector('.pswp') === null");
        $page->script($tap);
        waitUntil($page, "document.querySelector('.pswp--open') !== null");
    });

    // Closed on another photograph, the stage comes back on that one.
    it('leaves the stage on the photograph the viewer was closed on', function () {
        $page = galleryOpen($this->piece);
        $page->click('#stage-track');
        waitUntil($page, "document.querySelector('.pswp__counter')?.textContent.replace(/\\s/g, '') === '1/4'");
        $page->wait(0.5);
        $page->keys('.pswp', 'ArrowRight');
        waitUntil($page, "document.querySelector('.pswp__counter')?.textContent.replace(/\\s/g, '') === '2/4'");
        $page->keys('.pswp', 'Escape');
        waitUntil($page, "document.querySelector('.pswp') === null");

        $page->assertSeeIn('#stage-counter', '2 / 4');
        expect($page->script(GALLERY_SHOWING))->toBe(1);
    });

    it('swaps the set with the colour, and drops the strip for a single photograph', function () {
        $page = galleryOpen($this->piece);
        $page->click(galleryOption('Branco e Prateado'));
        waitUntil($page, "document.getElementById('thumb-strip').hidden");
        $page->assertMissing('#stage-counter')->assertDisabled('[data-bs-slide=next]');

        $page->click(galleryOption('Preto e Dourado'));
        waitUntil($page, "document.querySelectorAll('.strip-thumb').length === 4");
        $page->assertSeeIn('#stage-counter', '1 / 4');
    });

    // Showing another colour's photograph would be a lie about what the shopper picked.
    // The placeholder is inserted into the stage rather than replacing it, so the photograph has to come back.
    it('draws the placeholder for a colour with no photographs, and brings the photographs back', function () {
        $page = galleryOpen($this->piece);
        $page->click(galleryOption('Verde e Dourado'));
        waitUntil($page, "document.querySelectorAll('#gallery-stage .product-placeholder').length === 1");

        $page->assertMissing('#stage-track')->assertNoJavaScriptErrors();
        expect($page->script("document.getElementById('gallery-stage').tabIndex"))->toBe(-1);

        $page->click(galleryOption('Preto e Dourado'));
        waitUntil($page, "document.querySelectorAll('#gallery-stage .product-placeholder').length === 0");

        $page->assertVisible('#stage-track')->assertCount('.strip-thumb', 4);
        expect($page->script("document.getElementById('gallery-stage').tabIndex"))->toBe(0);
    });
});
