<?php

/*
 * The dashboard at phone width: a tab bar at the foot with the four sections
 * used most and "Mais" for the rest, and dialogs that rise from the bottom edge
 * as sheets.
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
