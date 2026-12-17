<?php

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;

/*
 * The dashboard's list of pieces pages through the catalogue and asks the server
 * for its counts. It used to load every piece, and stopped working at the API's
 * hundred-row limit.
 */

beforeEach(function () {
    signIn();
    $type = productType();
    foreach (range(1, 55) as $n) {
        Product::create(['name' => sprintf('Peça %02d', $n), 'description' => '', 'type_id' => $type['id']]);
    }

    $photographed = Product::firstWhere('name', 'Peça 01');
    $variant = ProductVariant::create(['product_id' => $photographed->id, 'color_set_id' => makeColorSet('Branco')['id']]);
    ProductImage::create(['product_id' => $photographed->id, 'variant_id' => $variant->id, 'url' => '/static/img/a.jpg']);
});

function productsPageRows($page): int
{
    return $page->script("() => document.querySelectorAll('#product-list tr[data-product-id]').length");
}

function productsPageOpen()
{
    $page = visit('/dashboard/products')->resize(1280, 900);
    $page->assertPresent('#product-list tr[data-product-id]');

    return $page;
}

it('shows the first page, and counts the whole catalogue', function () {
    $page = productsPageOpen();

    expect(productsPageRows($page))->toBe(50);
    $page->assertSeeIn('#product-count', '55 peças')
        ->assertSeeIn('#product-count', '54 sem fotografia')
        ->assertVisible('#product-pager')
        ->assertSeeIn('#pager-label', 'Página 1 de 2')
        ->assertNoJavaScriptErrors();
});

// Without these the icon sits top-left, or the circle's cqw width resolves
// against the viewport. A comment-stripping regex deleted them once. The
// dashboard does not load store.css, so they have to come from theme.css.
it('centres the tile of a piece with no photograph', function () {
    $page = productsPageOpen();

    expect($page->script("(s => [s.display, s.alignItems, s.justifyContent, s.containerType])(getComputedStyle(document.querySelector('#product-list .product-placeholder')))"))
        ->toBe(['flex', 'center', 'center', 'inline-size']);
});

it('moves between pages', function () {
    $page = productsPageOpen();

    $page->click('#pager-next');
    waitUntil($page, "document.querySelectorAll('#product-list tr[data-product-id]').length === 5");
    $page->assertSeeIn('#pager-label', 'Página 2 de 2')->assertSee('Peça 55');

    $page->click('#pager-prev');
    waitUntil($page, "document.querySelectorAll('#product-list tr[data-product-id]').length === 50");
    $page->assertSeeIn('#pager-label', 'Página 1 de 2')->assertSee('Peça 01');
});

it('shows a collection name in the filter as text, not markup', function () {
    makeCollection('<b>Negrito</b>');
    $page = productsPageOpen();

    expect($page->script("() => [...document.querySelectorAll('#filter-collection option')].map((o) => o.textContent)"))
        ->toContain('<b>Negrito</b>');
});

it('filters by photograph on the server, back on the first page', function () {
    $page = productsPageOpen();
    $page->click('#pager-next');
    waitUntil($page, "document.querySelectorAll('#product-list tr[data-product-id]').length === 5");

    $page->select('#filter-photos', 'some');
    waitUntil($page, "document.querySelectorAll('#product-list tr[data-product-id]').length === 1");

    $page->assertSee('Peça 01')->assertMissing('#product-pager')->assertSeeIn('#product-count', '1 de 55 peças');
});

// The count in the head is a way to the pieces it counts.
it('lists the pieces without a photograph from the head', function () {
    $page = productsPageOpen();
    waitUntil($page, "!!document.querySelector('#product-count [data-show-missing]')");

    $page->click('#product-count [data-show-missing]');
    waitUntil($page, "document.querySelector('#product-count').textContent.includes('54 de 55')");

    $page->assertValue('#filter-photos', 'none')
        ->assertCount('#product-count [data-show-missing]', 0);
    expect(productsPageRows($page))->toBe(50);
});

it('says when nothing matches, and clears the filters from there', function () {
    $page = productsPageOpen();
    $page->fill('#filter-q', 'garrafão');
    waitUntil($page, "!!document.querySelector('#product-list .empty-state')");

    $page->assertSeeIn('#product-list', 'Nenhuma peça corresponde aos filtros');
    $page->click('#product-list [data-clear-filters]');
    waitUntil($page, "document.querySelectorAll('#product-list tr[data-product-id]').length === 50");

    $page->assertValue('#filter-q', '');
});

// Apagar is only in the row's "⋯" menu, never beside Editar.
it('deletes from the row menu after saying what goes', function () {
    $page = productsPageOpen();
    $row = '#product-list tr[data-product-id]:has-text("Peça 02")';

    expect($page->script("() => document.querySelectorAll('#product-list .dash-row-actions > [data-product-action=delete]').length"))->toBe(0);

    $page->click("{$row} [data-bs-toggle=\"dropdown\"]");
    $page->click("{$row} .dropdown-menu [data-product-action=\"delete\"]");
    waitUntil($page, "document.getElementById('deleteProductModal').contains(document.activeElement)");

    expect($page->script('() => document.activeElement.textContent.trim()'))->toBe('Cancelar');
    $page->assertSeeIn('#deleteProductModal', 'Apagar esta peça?')
        ->assertSeeIn('#deleteProductModal', 'Peça 02');

    $page->click('#deleteProductModal [data-dialog-confirm]');
    waitUntil($page, "![...document.querySelectorAll('#product-list .dash-row-name')].some(n => n.textContent === 'Peça 02')");

    expect(Product::where('name', 'Peça 02')->exists())->toBeFalse();
});

it('keeps the filters in the address, so a reload keeps them', function () {
    $type = makeProductType('Moldura');
    $page = productsPageOpen();

    $page->select('#filter-type', 'Moldura');
    $page->select('#filter-photos', 'none');
    waitUntil($page, "location.search.includes('fotos=none')");
    expect($page->script('location.search'))->toBe("?tipo={$type['id']}&fotos=none");

    $page->script('() => location.reload()');
    waitUntil($page, "document.getElementById('filter-photos').value === 'none'");
    expect($page->value('#filter-type'))->toBe((string) $type['id']);

    $page->click('#filter-clear');
    expect($page->script('location.search'))->toBe('');
});

// Every save remounted the filter bar, appending each type and collection
// again, until the Tipo menu listed every family several times over.
it('keeps one filter option per type after saving a piece', function () {
    $page = productsPageOpen();
    $page->script("document.querySelector('#product-list tr[data-product-id] .dash-row-name').click()");
    waitUntil($page, "document.getElementById('editProductModal').classList.contains('show')");

    $page->click('#editProductModal #edit-tabs [data-bs-target="#edit-pane-details"]');
    $page->click('#editProductModal #edit-submit');
    waitUntil($page, "!document.getElementById('editProductModal').classList.contains('show')");

    $values = $page->script("[...document.querySelectorAll('#filter-type option')].map(o => o.value)");
    expect($values)->toBe(array_values(array_unique($values)));
});
