<?php

/*
 * The storefront's phone menu: a Bootstrap sheet over a dimmed page, which
 * holds focus while open, gives it back to the menu button when it closes,
 * and closes on its own when a link in it is chosen.
 */

function storeMenuOpen()
{
    $page = visit('/', ['viewport' => ['width' => 390, 'height' => 860]]);
    $page->click('[aria-controls="store-nav"]');
    waitUntil($page, "document.querySelector('#store-nav').classList.contains('show')");

    return $page;
}

it('opens over a dimmed page with focus inside the sheet', function () {
    $page = storeMenuOpen();

    $page->assertCount('.offcanvas-backdrop', 1)
        ->assertAttribute('#store-nav', 'role', 'dialog')
        ->assertAttribute('#store-nav', 'aria-modal', 'true');
    expect($page->script("document.getElementById('store-nav').contains(document.activeElement)"))->toBeTrue()
        ->and($page->script("[...document.querySelectorAll('#store-nav .nav-link')].map(a => a.textContent.trim())"))->toBe(['Início', 'Peças', 'Contactos']);
});

it('draws its header where the navbar has the brand and the menu button', function () {
    $page = storeMenuOpen();

    expect(box($page, '.store-menu-close'))->toBe(box($page, '[aria-controls="store-nav"]'))
        ->and(box($page, '.store-menu .store-logo'))->toBe(box($page, '.navbar-brand .store-logo'));
});

it('gives focus back to the menu button when closed', function () {
    $page = storeMenuOpen();
    $page->keys('#store-nav', 'Escape');
    waitUntil($page, "!document.querySelector('#store-nav').classList.contains('show')");

    waitUntil($page, "document.activeElement.matches('[aria-controls=\"store-nav\"]')");
    $page->assertCount('.offcanvas-backdrop', 0);
});

it('closes and goes down to the contacts from Contactos', function () {
    $page = storeMenuOpen();
    $page->click('#store-nav a[href="#contacts"]');

    waitUntil($page, "!document.querySelector('#store-nav').classList.contains('show') && location.hash === '#contacts'");
    waitUntil($page, "Math.abs(document.getElementById('contacts').getBoundingClientRect().top) < innerHeight");
    expect($page->script('scrollY'))->toBeGreaterThan(500);
});

it('keeps the links in the navbar on a desktop', function () {
    $page = visit('/', ['viewport' => ['width' => 1440, 'height' => 900]]);

    expect(box($page, '[aria-controls="store-nav"]'))->toBeNull()
        ->and(box($page, '#store-nav .offcanvas-header'))->toBeNull()
        ->and(box($page, '#store-nav a[href="#contacts"]')['y'])->toBeLessThan(88);
});
