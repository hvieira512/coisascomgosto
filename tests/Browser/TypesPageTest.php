<?php

/*
 * The dashboard's Tipos page: what families the catalogue is filed under, and
 * what the pieces are made of. Both are counted in SQL — counting in the browser
 * would have been quietly wrong past the hundred-product page limit.
 */

beforeEach(fn () => signIn());

function typesPageOpen(string $path = '/dashboard/types', string $ready = '#type-rows li[data-type-id]')
{
    $page = visit($path)->resize(1440, 1000);
    $page->assertPresent($ready);

    return $page;
}

function typesPageEditProduct(array $product)
{
    $row = "#product-list li[data-product-id=\"{$product['id']}\"]";
    $page = typesPageOpen('/dashboard/products', $row);
    $page->click($row);
    $page->assertPresent('#pf-materials');

    return $page;
}

describe('the types ledger', function () {
    it('shows a count and a photograph of one of its pieces', function () {
        $box = makeProductType('Caixa');
        $product = makeProduct('Caixa Redonda', typeId: $box['id']);
        $variant = makeVariant($product, makeColorSet('Branco e Dourado'));
        $this->postJson("/api/products/{$product['id']}/images", ['variant_id' => $variant['id'], 'url' => '/static/img/caixa.jpg'])
            ->assertCreated();

        $row = "#type-rows li[data-type-id=\"{$box['id']}\"]";
        $page = typesPageOpen(ready: $row);

        $page->assertSeeIn("{$row} .dash-row-cell", '1 peça')
            ->assertAttribute("{$row} img.dash-row-thumb", 'src', '/static/img/caixa.jpg')
            ->assertNoJavaScriptErrors();
    });

    it('falls back to its drawing when no piece is photographed', function () {
        $heart = makeProductType('Coracao', icon: 'heart');
        makeProduct('Coração de Viana', typeId: $heart['id']);

        $row = "#type-rows li[data-type-id=\"{$heart['id']}\"]";
        typesPageOpen(ready: $row)
            ->assertCount("{$row} img.dash-row-thumb", 0)
            ->assertPresent("{$row} .dash-type-icon use[href$='#heart']");
    });

    // With no drawing chosen the shop guesses one from the name; the page shows that guess, not a stand-in.
    it('draws the guess the shop draws for a type with no drawing of its own', function () {
        $heart = makeProductType('Coração');

        expect($this->getJson('/api/product-types/')->json('product_types.0'))
            ->toMatchArray(['icon' => null, 'drawing' => 'heart']);
        typesPageOpen(ready: "#type-rows li[data-type-id=\"{$heart['id']}\"]")
            ->assertPresent("#type-rows > li .dash-type-icon use[href$='#heart']");
    });

    // It used to print the icon's class name, which means nothing to the owners.
    it('draws the icon in the drawing column instead of naming it', function () {
        makeProductType('Caixa', icon: 'bottle-wine');

        $page = typesPageOpen();
        expect($page->text('#type-rows > li'))->not->toContain('bottle-wine');
        $page->assertPresent("#type-rows > li .dash-type-icon use[href$='#bottle-wine']");
    });

    it('counts types and pieces in the head', function () {
        $box = makeProductType('Caixa');
        makeProductType('Moldura');
        makeProduct('Caixa Redonda', typeId: $box['id']);
        makeProduct('Caixa de Joias', typeId: $box['id']);

        typesPageOpen()->assertSeeIn('#type-count', '2 tipos · 2 peças');
    });

    it('says so when a type has no pieces', function () {
        makeProductType('Tabuleiro');

        expect(typesPageOpen()->text('#type-rows > li'))->toContain('Sem peças');
    });
});

describe('a type that still has pieces', function () {
    // The refusal offers to show them, so it has to show those and no others.
    it('opens the products list filtered to its pieces', function () {
        $box = makeProductType('Caixa');
        $frame = makeProductType('Moldura');
        makeProduct('Caixa Redonda', typeId: $box['id']);
        makeProduct('Moldura Oval', typeId: $frame['id']);

        $row = "#type-rows li[data-type-id=\"{$box['id']}\"]";
        $page = typesPageOpen(ready: $row);
        $page->click("{$row} [data-bs-toggle=\"dropdown\"]");
        $page->assertSeeIn("{$row} .dropdown-menu", 'tem 1 peça');
        $page->click("{$row} .dropdown-menu [data-type-action=\"delete\"]");
        $page->assertSeeIn('#deleteTypeModal', 'Caixa ainda tem 1 peça');
        $page->click('#deleteTypeModal a[href^="/dashboard/products"]');

        $page->assertPathIs('/dashboard/products')
            ->assertPresent('#product-list li[data-product-id]')
            ->assertValue('#filter-type', (string) $box['id'])
            ->assertSee('Caixa Redonda')
            ->assertDontSee('Moldura Oval')
            ->assertNoJavaScriptErrors();
    });
});

describe('the materials panel', function () {
    it('counts the pieces made of each', function () {
        $wood = makeMaterial('Madeira');
        makeMaterial('Tecido');
        makeProduct('Caixa', materialIds: [$wood['id']]);
        makeProduct('Moldura', materialIds: [$wood['id']]);

        typesPageOpen(ready: '#material-rows li')
            ->assertSeeIn('#material-rows li:has-text("Madeira")', '2')
            ->assertSeeIn('#material-rows li:has-text("Tecido")', 'Sem peças')
            ->assertNoJavaScriptErrors();
    });

    it('counts a piece of two materials under both', function () {
        $wood = makeMaterial('Madeira');
        $paste = makeMaterial('Pasta de modelar');
        makeProduct('Manel e Maria', materialIds: [$wood['id'], $paste['id']]);

        typesPageOpen(ready: '#material-rows li')
            ->assertSeeIn('#material-rows li:has-text("Madeira")', '1')
            ->assertSeeIn('#material-rows li:has-text("Pasta de modelar")', '1');
    });
});

// Chips, because a piece may be made of several materials.
describe('what a piece is made of', function () {
    it('keeps both materials of a piece made of two', function () {
        $wood = makeMaterial('Madeira');
        $paste = makeMaterial('Pasta de modelar');
        $product = makeProduct('Manel e Maria', materialIds: [$wood['id']]);

        $page = typesPageEditProduct($product)->assertCount('#pf-materials .choice-chip', 2);
        expect($page->script("() => document.querySelector('#pf-materials input[value=\"{$wood['id']}\"]').checked"))->toBeTrue();

        $page->click('#pf-materials .choice-chip:has-text("Pasta de modelar")');
        $page->click('#edit-submit');
        $page->assertMissing('#editProductModal.show');

        expect($this->getJson("/api/products/{$product['id']}")->json('materials.*.name'))->toBe(['Madeira', 'Pasta de modelar']);
        $page->assertNoJavaScriptErrors();
    });

    it('leaves the piece unclassified when every chip is unpressed', function () {
        // The list replaces what was there, so "none" has to be sendable.
        $wood = makeMaterial('Madeira');
        $product = makeProduct('Vinho', materialIds: [$wood['id']]);

        $page = typesPageEditProduct($product);
        $page->click('#pf-materials .choice-chip:has-text("Madeira")');
        $page->click('#edit-submit');
        $page->assertMissing('#editProductModal.show');

        expect($this->getJson("/api/products/{$product['id']}")->json('materials'))->toBe([]);
    });
});
