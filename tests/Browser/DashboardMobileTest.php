<?php

/*
 * The dashboard at phone width: a tab bar at the foot with the four sections
 * used most and "Mais" for the rest, rows that are cards, and dialogs that rise
 * from the bottom edge as sheets.
 */

const MOBILE_WIDTH = 390;

beforeEach(function () {
    signIn(makeUser('phone'));
    $product = makeProduct('Caixa Redonda');

    // Real colour names, because that is what a card has to fit.
    foreach (['Branco e Dourado', 'Preto e Dourado', 'Vermelho e Branco'] as $name) {
        makeVariant($product, makeColorSet($name, [makeColor("Cor {$name}")['id']]));
    }
});

// The browser is not up yet in beforeEach, so each test opens the page itself.
function mobilePhone(string $path = '/dashboard/products')
{
    $page = visit($path)->resize(MOBILE_WIDTH, 780);
    $page->page()->waitForSelector('.dash-tabbar');
    if ($path === '/dashboard/products') {
        $page->page()->waitForSelector('#product-list tr[data-product-id] >> nth=0');
    }

    return $page;
}

function mobileOpenEditor($page): void
{
    $page->script("document.querySelector('#product-list tr[data-product-id] .dash-row-name').click()");
    $page->page()->waitForSelector('#editProductModal', ['state' => 'visible']);
}

describe('the tab bar', function () {
    it('sits at the foot with four sections and Mais', function () {
        $page = mobilePhone();
        $state = $page->script(<<<'JS'
            () => {
                const bar = document.querySelector('.dash-tabbar');
                const box = bar.getBoundingClientRect();
                return {
                    bottom: Math.round(box.bottom),
                    viewport: window.innerHeight,
                    labels: [...bar.querySelectorAll('.dash-tab')].map(t => t.textContent.trim()),
                    rail: getComputedStyle(document.querySelector('.dash-rail')).display,
                };
            }
            JS);

        expect($state['bottom'])->toBe($state['viewport'])
            ->and($state['labels'])->toBe(['Início', 'Peças', 'Cores', 'Coleções', 'Mais'])
            ->and($state['rail'])->toBe('none');
        $page->assertNoJavaScriptErrors();
    });

    it('marks the page you are on', function () {
        $page = mobilePhone();

        expect(trim($page->text('.dash-tabbar [aria-current="page"]')))->toBe('Peças');
    });

    it('keeps every tab a fingertip tall', function () {
        $heights = mobilePhone()->script("[...document.querySelectorAll('.dash-tab')].map(t => t.getBoundingClientRect().height)");

        foreach ($heights as $height) {
            expect($height)->toBeGreaterThanOrEqual(44);
        }
    });

    it('marks Mais on a page that lives in it', function () {
        $page = mobilePhone('/dashboard/events');

        $page->assertAttributeContains('#moreToggle', 'class', 'active');
    });

    it('opens the rest and the account in a sheet from Mais', function () {
        $page = mobilePhone();
        $page->click('#moreToggle');
        $page->page()->waitForSelector('#moreSheet.show');
        waitUntil($page, "Math.round(document.getElementById('moreSheet').getBoundingClientRect().bottom) <= window.innerHeight");

        $page->assertSeeIn('#moreSheet', 'Tipos e materiais')
            ->assertSeeIn('#moreSheet', 'Eventos')
            ->assertSeeIn('#moreSheet', 'Contactos')
            ->assertSeeIn('#moreSheet', 'Ver a loja')
            ->assertSeeIn('#moreSheet .dash-account', 'phone')
            ->assertPresent('#moreSheet form[action="/logout"] button')
            ->assertCount('.offcanvas-backdrop', 1);
    });

    it('opens the same sheet from the account disc in the head', function () {
        $page = mobilePhone();
        $page->click('.dash-head-account');
        $page->page()->waitForSelector('#moreSheet.show');

        $page->assertSeeIn('#moreSheet .dash-account', 'phone');
    });

    it('does not cover the last row', function () {
        $page = mobilePhone();
        $page->script('window.scrollTo(0, document.body.scrollHeight)');

        $covered = $page->script(<<<'JS'
            () => {
                const last = [...document.querySelectorAll('#product-list > tr')].at(-1).getBoundingClientRect();
                return last.bottom > document.querySelector('.dash-tabbar').getBoundingClientRect().top + 1;
            }
            JS);

        expect($covered)->toBeFalse();
    });
});

describe('a record is a card', function () {
    it('drops the column header', function () {
        expect(mobilePhone()->script("getComputedStyle(document.querySelector('.dash-table > thead')).display"))->toBe('none');
    });

    // The honest test is trying to move it: documentElement.scrollWidth counts
    // descendant scrollports.
    it('does not scroll the page sideways', function () {
        $page = mobilePhone();
        $page->script('window.scrollTo(300, 0)');

        expect($page->script('window.scrollX'))->toBe(0);
    });

    it('leads to the editor with a chevron, Apagar being inside it', function () {
        $page = mobilePhone();
        $state = $page->script(<<<'JS'
            () => {
                const row = document.querySelector('#product-list tr[data-product-id]');
                return {
                    go: getComputedStyle(row.querySelector('.dash-row-go')).display,
                    menu: getComputedStyle(row.querySelector('.dash-row-actions')).display,
                    width: Math.round(row.getBoundingClientRect().width),
                };
            }
            JS);

        expect($state['go'])->not->toBe('none')
            ->and($state['menu'])->toBe('none')
            ->and($state['width'])->toBeLessThanOrEqual(MOBILE_WIDTH);
    });

    it('does not truncate the colour name it shows', function () {
        $page = mobilePhone();

        $clipped = $page->script("[...document.querySelectorAll('#product-list .color-set-name')].filter(el => el.checkVisibility() && el.scrollWidth > el.clientWidth + 1).length");

        expect($clipped)->toBe(0);
    });

    it('opens the editor on a tap', function () {
        $page = mobilePhone();
        $page->click('#product-list tr[data-product-id] >> nth=0');

        $page->page()->waitForSelector('#editProductModal.show');
        $page->assertVisible('#editProductModal');
    });
});

describe('a dialog is a bottom sheet', function () {
    it('rises from the bottom edge with rounded top corners', function () {
        $page = mobilePhone();
        mobileOpenEditor($page);
        waitUntil($page, "document.getElementById('editProductModal').contains(document.activeElement)");

        $state = $page->script(<<<'JS'
            () => {
                const content = document.querySelector('#editProductModal .modal-content');
                const box = content.getBoundingClientRect();
                const style = getComputedStyle(content);
                return {
                    bottom: Math.round(box.bottom),
                    width: Math.round(box.width),
                    viewport: window.innerHeight,
                    topRadius: parseFloat(style.borderTopLeftRadius),
                    bottomRadius: parseFloat(style.borderBottomLeftRadius),
                };
            }
            JS);

        expect($state['bottom'])->toBe($state['viewport'])
            ->and($state['width'])->toBe(MOBILE_WIDTH)
            ->and($state['topRadius'])->toBeGreaterThanOrEqual(24)
            ->and($state['bottomRadius'])->toEqual(0);
    });

    // The max-height used to be on the wrong box and the colours panel came out
    // taller than the dialog.
    it('scrolls a tall panel inside the sheet', function () {
        $page = mobilePhone();
        mobileOpenEditor($page);
        $page->click('#edit-tabs li[data-tab="variants"] .nav-link');

        $state = $page->script(<<<'JS'
            () => {
                const content = document.querySelector('#editProductModal .modal-content');
                const body = content.querySelector('.modal-body');
                return {
                    fits: content.getBoundingClientRect().height <= window.innerHeight,
                    bodyOverflow: getComputedStyle(body).overflowY,
                    pageLocked: getComputedStyle(document.body).overflow,
                };
            }
            JS);

        expect($state['fits'])->toBeTrue('the sheet is taller than the screen')
            ->and($state['bodyOverflow'])->toBe('auto')
            ->and($state['pageLocked'])->toBe('hidden');
    });

    it('lets the page scroll again once it closes', function () {
        $page = mobilePhone();
        mobileOpenEditor($page);
        // Escape is handled on the modal element, so it has to hold focus first.
        waitUntil($page, "document.getElementById('editProductModal').contains(document.activeElement)");
        $page->keys(':focus', 'Escape');
        $page->page()->waitForSelector('#editProductModal', ['state' => 'hidden']);
        waitUntil($page, "!document.body.classList.contains('modal-open')");

        expect($page->script('getComputedStyle(document.body).overflow'))->not->toBe('hidden');
        $page->assertCount('.modal-backdrop', 0);
    });
});
