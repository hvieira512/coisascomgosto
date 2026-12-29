<?php

use App\Models\Contact;

/*
 * The narrowest phone against the longest words the shop has: a long name, one
 * with no break in it, the Instagram handle, the seller's details. Tried rather
 * than measured: documentElement.scrollWidth counts descendant scrollports.
 */

beforeEach(function () {
    signIn();
    $this->piece = makeProduct('Coração de Mesa com Filigrana Pintada à Mão e Nome Personalizado dos Noivos');
    // Photographed, so the dashboard's "Por fazer" names only the piece above.
    $unbroken = makeProduct('Supercalifragilisticexpialidociouscoraçãodeviana');
    attachPhoto($unbroken['id'], makeVariant($unbroken)['id'], '/static/img/products/caixa-redonda-dourado.jpg');
    makeEvent('Mostra de Artesanato de Arcos de Valdevez', '2026-08-01');

    $this->shop = Contact::shop()->only('seller_name', 'seller_nif', 'instagram_url');
    Contact::shop()->update([
        'seller_name' => 'Fernando Teste',
        'seller_nif' => '123456789',
        'instagram_url' => 'https://www.instagram.com/coisascomgosto.vianadocastelo/',
    ]);
});

// The contacts row is seeded rather than truncated: left filled, it would leak into the feature tests.
afterEach(fn () => Contact::shop()->update($this->shop));

it('fits a 320px phone without scrolling sideways', function (string $path) {
    $page = visit(sprintf($path, $this->piece['id']))->resize(320, 700);
    waitUntil($page, "document.readyState === 'complete' && !document.querySelector('.placeholder, .product-skeleton, [aria-busy=\"true\"]')");

    $page->script('window.scrollTo(300, 0)');

    expect($page->script('window.scrollX'))->toBe(0);
    $page->assertNoJavaScriptErrors();
})->with(['/', '/products', '/products/%d', '/terms', '/dashboard/home', '/dashboard/products']);
