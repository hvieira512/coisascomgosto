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

/**
 * Two colours: one photographed twice, one not at all. Two photographs give the
 * strip something to preview, and a colour with none is half the catalogue.
 */
function galleryPiece(): array
{
    $product = makeProduct('Coração de Mesa');
    $white = makeColor('Branco', '#FFFFFF');
    $gold = makeColor('Dourado', '#C8A24B');
    $photographed = makeVariant($product, makeColorSet('Branco e Dourado', [$white['id'], $gold['id']]));
    makeVariant($product, makeColorSet('Preto e Branco', [$white['id']]));

    galleryUpload($product, $photographed);
    galleryUpload($product, $photographed);

    return $product;
}

function galleryOpen(array $product, int $width = 1280, int $height = 1000)
{
    $page = visit("/products/{$product['id']}")->resize($width, $height);
    waitUntil($page, "document.querySelector('#thumb-strip .strip-thumb') !== null");

    return $page;
}

/** Not waiting on the strip: a colour with one photograph has nothing to preview. */
function galleryOpenSpread(array $product)
{
    $page = visit("/products/{$product['id']}")->resize(1280, 1000);
    waitUntil($page, "document.querySelector('.variant-option:has(:checked)') !== null");

    return $page;
}

describe('a piece photographed twice in one colour', function () {
    beforeEach(function () {
        $this->piece = galleryPiece();
    });

    describe('the strip', function () {
        it('shows every photograph of the chosen colour', function () {
            galleryOpen($this->piece)->assertCount('.strip-thumb', 2)->assertNoJavaScriptErrors();
        });

        // The stage is square now, so the row under it costs nothing it needs.
        it('runs under the stage as a row', function () {
            $page = galleryOpen($this->piece);
            $stage = box($page, '#gallery-stage');
            $strip = box($page, '#thumb-strip');

            expect($strip['y'])->toBeGreaterThanOrEqual($stage['y'] + $stage['height'], 'the strip is not under it')
                ->and($strip['width'])->toBeGreaterThan($strip['height'], 'the strip is not a row');
        });

        it('leaves the stage the rest of the column', function () {
            $fills = galleryOpen($this->piece)->script(<<<'JS'
                (() => {
                    const el = document.getElementById('gallery-stage');
                    const column = el.closest('.gallery');
                    return el.getBoundingClientRect().width >= column.clientWidth - 2;
                })()
                JS);

            expect($fills)->toBeTrue("something other than the photograph is taking the column's width");
        });

        // Marking the thumbnail used to scroll the page down to a strip below the fold.
        it('leaves the page where it is when the strip is below the fold', function () {
            $page = galleryOpen($this->piece, 1280, 700);
            $page->script('window.scrollTo(0, 0)');
            $page->click('[data-bs-slide=next]');
            $page->wait(0.6);

            expect($page->script('window.scrollY'))->toBe(0);
        });

        it('changes the photograph when a thumbnail is clicked', function () {
            $page = galleryOpen($this->piece);

            $page->click('.strip-thumb >> nth=1');
            waitUntil($page, GALLERY_SHOWING.' === 1');

            $page->assertSeeIn('#stage-counter', '2 / 2');
        });

        it('marks the active thumbnail', function () {
            $page = galleryOpen($this->piece);
            $page->assertAttribute('.strip-thumb >> nth=0', 'aria-current', 'true');

            $page->click('.strip-thumb >> nth=1');

            $page->assertAttribute('.strip-thumb >> nth=1', 'aria-current', 'true')
                ->assertAttributeMissing('.strip-thumb >> nth=0', 'aria-current');
        });

        // The border is 2px in both states rather than growing when active.
        it('does not resize the marked thumbnail', function () {
            $page = galleryOpen($this->piece);
            $size = "(() => { const b = document.querySelectorAll('.strip-thumb')[1].getBoundingClientRect(); return [Math.round(b.width), Math.round(b.height)]; })()";
            $before = $page->script($size);

            $page->click('.strip-thumb >> nth=1');

            expect($page->script($size))->toBe($before);
        });
    });

    /*
     * A tap on the photograph opens it full screen, and nothing said so. The cue
     * is furniture, not a control — the whole stage is the target — so it lets
     * the click through.
     */
    describe('the stage says it opens', function () {
        it('puts the cue on the photograph', function () {
            galleryOpen($this->piece)->assertVisible('#stage-zoom')->assertSeeIn('#stage-zoom', 'Ampliar');
        });

        it('sits on the stage, opposite the counter', function () {
            $page = galleryOpen($this->piece);
            $zoom = box($page, '#stage-zoom');
            $counter = box($page, '#stage-counter');
            $stage = box($page, '#gallery-stage');

            expect($zoom['x'])->toBeLessThan($counter['x'])
                // On the photograph, not above or below it.
                ->and($zoom['y'])->toBeGreaterThan($stage['y'])
                ->and($zoom['y'] + $zoom['height'])->toBeLessThanOrEqual($stage['y'] + $stage['height'] + 1);
        });

        it('does not swallow the click', function () {
            expect(galleryOpen($this->piece)->script("getComputedStyle(document.getElementById('stage-zoom')).pointerEvents"))->toBe('none');
        });

        it('is hidden when there is nothing to enlarge', function () {
            $page = galleryOpen($this->piece);
            $page->click(galleryOption('Preto e Branco'));
            waitUntil($page, "document.querySelector('#gallery-stage .product-placeholder') !== null");

            $page->assertMissing('#stage-zoom');
        });

        // Unlike the counter and the strip, which need something to count.
        it('still shows the cue for one photograph', function () {
            $page = galleryOpen($this->piece);
            $page->click(galleryOption('Branco e Dourado'));
            waitUntil($page, "document.querySelector('#stage-zoom:not([hidden])') !== null");

            $page->assertVisible('#stage-zoom');
        });
    });

    // Showing another colour's photograph would be a lie about what the shopper picked.
    describe('a colour with no photographs of its own', function () {
        it('draws the placeholder rather than another colour\'s photograph', function () {
            $page = galleryOpen($this->piece);
            $photographed = $page->attribute('.carousel-item img >> nth=0', 'src');

            $page->click(galleryOption('Preto e Branco'));
            waitUntil($page, "document.querySelectorAll('#gallery-stage .product-placeholder').length === 1");

            $page->assertMissing('#stage-track')->assertNoJavaScriptErrors();
            expect($photographed)->not->toBeEmpty('the photographed colour had nothing to show either');
        });

        // The placeholder is inserted into the stage rather than replacing it, so the photograph has to come back.
        it('brings the photograph back for the photographed colour', function () {
            $page = galleryOpen($this->piece);
            $page->click(galleryOption('Preto e Branco'));
            waitUntil($page, "document.querySelector('#gallery-stage .product-placeholder') !== null");

            $page->click(galleryOption('Branco e Dourado'));
            waitUntil($page, "document.querySelectorAll('#gallery-stage .product-placeholder').length === 0");

            $page->assertVisible('#stage-track')->assertCount('.strip-thumb', 2);
        });

        it('takes the placeholder out of the tab order, and puts the photograph back in', function () {
            $page = galleryOpen($this->piece);
            $page->click(galleryOption('Preto e Branco'));
            waitUntil($page, "document.querySelector('#gallery-stage .product-placeholder') !== null");
            expect($page->script("document.getElementById('gallery-stage').tabIndex"))->toBe(-1);

            $page->click(galleryOption('Branco e Dourado'));
            waitUntil($page, "document.querySelector('#gallery-stage .product-placeholder') === null");
            expect($page->script("document.getElementById('gallery-stage').tabIndex"))->toBe(0);
        });
    });

    /*
     * The stage used to take its height from the panel beside it, which turned
     * the photograph into a letterbox. It carries its own square shape.
     */
    describe('the stage keeps its own shape', function () {
        it('never stretches the photograph', function () {
            $box = box(galleryOpen($this->piece), '#gallery-stage');

            expect(abs($box['width'] / $box['height'] - 1))->toBeLessThan(0.01);
        });

        // The photograph's box fills the stage; `contain` then fits the whole piece inside it.
        it('lays the photograph across the whole stage', function () {
            $edges = galleryOpen($this->piece)->script(<<<'JS'
                (() => {
                    const box = document.getElementById('gallery-stage').getBoundingClientRect();
                    const points = [
                        [box.x + 6, box.y + box.height / 2],
                        [box.right - 6, box.y + box.height / 2],
                        [box.x + box.width / 2, box.y + 6],
                        [box.x + box.width / 2, box.bottom - 6],
                    ];
                    return points.map(([x, y]) => document.elementFromPoint(x, y)?.matches('.carousel-item img'));
                })()
                JS);

            expect($edges)->toBe(array_fill(0, 4, true));
        });

        // An <img> at height: 100% falls back to its own aspect ratio while the height is worked out.
        it('does not let the photograph decide the height', function () {
            expect(galleryOpen($this->piece)->script("getComputedStyle(document.querySelector('.carousel-item img')).position"))->toBe('absolute');
        });

        // A tall bottle opener cropped to the square showed only its middle.
        it('shows the whole photograph', function () {
            expect(galleryOpen($this->piece)->script("getComputedStyle(document.querySelector('.carousel-item img')).objectFit"))->toBe('contain');
        });
    });

    // They were ‹ and › characters, which needed 1.4rem to read as arrows.
    it('draws the arrows as icons rather than punctuation', function () {
        $page = galleryOpen($this->piece);

        foreach (['[data-bs-slide=prev]', '[data-bs-slide=next]'] as $control) {
            $page->assertCount("{$control} svg.icon", 1);
            expect(trim($page->script("document.querySelector('{$control}').innerText")))->toBe('', "{$control} still has a glyph");
        }
        $page->assertAttribute('[data-bs-slide=prev] use', 'href', '/static/icons/lucide.svg#chevron-left')
            ->assertAttribute('[data-bs-slide=next] use', 'href', '/static/icons/lucide.svg#chevron-right');
    });

    // The arrows sit inside the stage, and its Enter used to open the lightbox over the arrow's own click.
    it('turns the photograph with Enter on an arrow without opening it', function () {
        $page = galleryOpen($this->piece);
        $page->keys('[data-bs-slide=next]', 'Enter');
        $page->wait(1);

        $page->assertSeeIn('#stage-counter', '2 / 2')->assertMissing('.pswp');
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

    describe('on a phone', function () {
        // Thumbnails a fingertip wide were a mouse's way through; a phone swipes the photograph and reads the dots.
        it('puts dots under the photograph instead of the thumbnails', function () {
            $page = galleryOpen($this->piece, 390, 780);

            $page->assertVisible('#thumb-strip')->assertCount('.strip-thumb', 2);
            expect($page->script("[...document.querySelectorAll('.strip-thumb img')].some((img) => img.checkVisibility())"))->toBeFalse()
                ->and(box($page, '.strip-thumb')['height'])->toBeLessThan(10);
            expect($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse();
        });

        it('still fits the photograph', function () {
            expect(box(galleryOpen($this->piece, 390, 780), '#gallery-stage')['width'])->toBeLessThanOrEqual(390);
        });
    });
});

// Every angle of one colour: the strip, the arrows, the counter and the lightbox all walk the same four.
describe('a colour photographed from four angles', function () {
    beforeEach(function () {
        $this->piece = makeProduct('Moldura Filigrana');
        $white = makeColor('Branco', '#FFFFFF');
        $four = makeVariant($this->piece, makeColorSet('Preto e Dourado', [$white['id']]));
        $one = makeVariant($this->piece, makeColorSet('Branco e Prateado', [$white['id']]));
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

    it('fits the narrowest phone', function () {
        expect(galleryOpen($this->piece, 320, 640)->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse();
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

    it('opens the lightbox on the photograph on the stage', function () {
        $page = galleryOpen($this->piece);
        $page->click('.strip-thumb >> nth=2');
        $page->click('#gallery-stage');
        waitUntil($page, "document.querySelector('.pswp--open') !== null");

        $page->assertSeeIn('.pswp__counter', '3 / 4');
    });
});

/*
 * Four photographs, one on each of four colours, and a fifth colour nobody has
 * photographed. Each colour shows its own, so there is nothing to preview and the
 * strip stays away — the others are reached through the swatches.
 */
describe('a piece photographed once per colour', function () {
    beforeEach(function () {
        $product = makeProduct('Caixa Redonda Filigrana');
        $white = makeColor('Branco', '#FFFFFF');

        $this->names = ['Branco e Dourado', 'Preto e Branco', 'Vermelho e Branco', 'Azul e Branco'];
        foreach ($this->names as $name) {
            galleryUpload($product, makeVariant($product, makeColorSet($name, [$white['id']])), "{$name}.jpg");
        }
        makeVariant($product, makeColorSet('Verde e Dourado', [$white['id']]));

        $this->product = $product;
    });

    // [hidden] is display: none and an explicit display outranks it, so the previous photograph stayed behind the placeholder.
    it('shows the placeholder for a colour nobody has photographed', function () {
        $page = galleryOpenSpread($this->product);
        $page->click(galleryOption('Verde e Dourado'));
        waitUntil($page, "document.querySelector('#gallery-stage .product-placeholder') !== null");

        $page->assertMissing('#stage-track');
        expect(box($page, '#stage-track'))->toBeNull();
    });

    // Offering every colour's photographs turned the page into a tour of the whole piece.
    it('offers only the chosen colour\'s photograph', function () {
        galleryOpenSpread($this->product)
            ->assertMissing('#thumb-strip')
            ->assertMissing('#stage-counter')
            ->assertNoJavaScriptErrors();
    });

    it('keeps the arrows within the colour', function () {
        galleryOpenSpread($this->product)->assertDisabled('[data-bs-slide=prev]')->assertDisabled('[data-bs-slide=next]');
    });

    it('shows another colour\'s photograph by choosing that colour', function () {
        $page = galleryOpenSpread($this->product);
        $before = $page->attribute('.carousel-item img', 'src');

        $page->click(galleryOption($this->names[2]));
        waitUntil($page, 'document.querySelector(".carousel-item img").getAttribute("src") !== '.json_encode($before));

        // It is this colour's own photograph, so nothing to disclaim.
        $page->assertMissing('#stage-note');
    });
});
