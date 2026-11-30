<?php

/*
 * The catalogue opens on its collections and only then on the pieces: one page
 * with two states. In the collections a "Já sabe o que procura?" card offers
 * the search and the type and material chips, which go straight to the pieces;
 * a collection's pieces take its name as the heading, the filters as a sidebar
 * and a breadcrumb back. Below lg the filters are a bottom sheet.
 *
 * Every test visits in its own body: a visit() from beforeEach runs before the
 * browser plugin has connected.
 */

beforeEach(fn () => signIn());

function collectionsWaitForCards($page, int $count): void
{
    waitUntil($page, "document.querySelectorAll('#product-grid .product-card').length === {$count}");
}

/** Two collections with pieces, one without, and a piece filed under none. */
function collectionsSeed(): array
{
    $box = makeProductType('Caixa');
    $frame = makeProductType('Moldura');
    $filigree = makeCollection('Filigrana', 'Volutas a pincel.');
    $embroidery = makeCollection('Bordados');
    makeCollection('Vazia');

    putInCollection(makeProduct('Caixa Redonda', typeId: $box['id']), $filigree);
    putInCollection(makeProduct('Caixa de Joias', typeId: $box['id']), $filigree);
    putInCollection(makeProduct('Bastidor', typeId: $frame['id']), $embroidery);
    makeProduct('Peça sem colecção', typeId: $box['id']);

    return compact('box', 'frame', 'filigree', 'embroidery');
}

function collectionsOpen(string $path = '/products', int $width = 1280, int $height = 900)
{
    $page = visit($path)->resize($width, $height);
    waitUntil($page, "document.querySelector('#collection-grid .collection-tile, #product-grid .product-card') !== null");
    waitUntil($page, "document.querySelector('.filter-entry input') !== null");

    return $page;
}

function collectionTile(string $name): string
{
    return ".collection-tile:has-text(\"{$name}\") >> nth=0";
}

function collectionsChip(string $name): string
{
    return ".filter-entry:has-text(\"{$name}\") >> nth=0";
}

function collectionsTileNames($page): array
{
    return $page->script("[...document.querySelectorAll('.collection-tile-name')].map(e => e.textContent.trim())");
}

function collectionsCards($page): int
{
    return $page->script("document.querySelectorAll('#product-grid .product-card').length");
}

function collectionsHidden($page, string $id): bool
{
    return $page->script("document.getElementById('{$id}').hidden");
}

function collectionsTitle($page): string
{
    return $page->script("document.getElementById('catalogue-title').textContent.replace(/\\s+/g, ' ').trim()");
}

function collectionsChecked($page, string $name): bool
{
    return $page->script("[...document.querySelectorAll('.filter-entry')].find(e => e.textContent.includes('{$name}')).querySelector('input').checked");
}

describe('the collections come first', function () {
    beforeEach(function () {
        $this->ids = collectionsSeed();
    });

    it('shows the collections with pieces, and a tile for everything', function () {
        $page = collectionsOpen();

        expect(collectionsTileNames($page))->toBe(['Filigrana', 'Bordados', 'Todas as peças'])
            ->and(collectionsCards($page))->toBe(0)
            ->and(collectionsHidden($page, 'grid-crumbs'))->toBeTrue();
        $page->assertNoJavaScriptErrors();
    });

    it('counts the pieces beside the heading', function () {
        $page = collectionsOpen();

        expect(collectionsTitle($page))->toBe('Tudo o que fazemos · 4 peças');
    });

    it('offers the search and the chips in the card over them', function () {
        $page = collectionsOpen();

        $page->assertSee('Já sabe o que procura?')
            ->assertVisible('#filter-search')
            ->assertVisible('[data-facet="types"] .filter-entry >> nth=0');
    });

    it('opens a collection in the same page, under its own name and a breadcrumb', function () {
        $page = collectionsOpen();
        $page->click(collectionTile('Filigrana'));
        collectionsWaitForCards($page, 2);

        expect($page->url())->toContain("collection_id={$this->ids['filigree']['id']}")
            ->and(collectionsHidden($page, 'collection-grid'))->toBeTrue()
            ->and(collectionsHidden($page, 'grid-crumbs'))->toBeFalse()
            ->and(collectionsTitle($page))->toBe('Filigrana');
        $page->assertSeeIn('#catalogue-lead', 'Volutas a pincel.')
            ->assertSeeIn('#grid-crumbs', 'Colecções')
            ->assertSeeIn('#result-count', '2 peças');
    });

    it('comes back through the breadcrumb', function () {
        $page = collectionsOpen();
        $page->click(collectionTile('Filigrana'));
        collectionsWaitForCards($page, 2);

        $page->click('#grid-crumbs [data-crumb-collections]');
        waitUntil($page, "!document.getElementById('collection-grid').hidden && document.querySelectorAll('.collection-tile').length === 3");

        expect($page->url())->not->toContain('collection_id')
            ->and(collectionsTitle($page))->toStartWith('Tudo o que fazemos');
    });

    it('comes back with the browser too', function () {
        $page = collectionsOpen();
        $page->click(collectionTile('Filigrana'));
        collectionsWaitForCards($page, 2);

        $page->script('history.back()');
        waitUntil($page, "!document.getElementById('collection-grid').hidden && document.querySelectorAll('.collection-tile').length === 3");

        expect($page->url())->not->toContain('collection_id');
    });

    it('reaches the piece that belongs to no collection through "Todas as peças"', function () {
        $page = collectionsOpen();
        $page->click(collectionTile('Todas as peças'));
        collectionsWaitForCards($page, 4);

        expect($page->url())->toContain('all=1')
            ->and(collectionsTitle($page))->toBe('Todas as peças');
        $page->assertSeeIn('#product-grid', 'Peça sem colecção');
    });

    it('goes straight to the pieces when a chip is ticked, and Back undoes it', function () {
        $page = collectionsOpen();
        $page->click(collectionsChip('Moldura'));
        collectionsWaitForCards($page, 1);

        expect($page->url())->toContain('all=1')->toContain("type_id={$this->ids['frame']['id']}")
            ->and(collectionsHidden($page, 'collection-grid'))->toBeTrue()
            ->and(collectionsChecked($page, 'Moldura'))->toBeTrue();
        $page->assertSeeIn('#product-grid .product-card-line', 'Bastidor');

        $page->script('history.back()');
        waitUntil($page, "!document.getElementById('collection-grid').hidden");
        expect(collectionsChecked($page, 'Moldura'))->toBeFalse();
    });

    it('carries a filter ticked inside a collection back out to the collections', function () {
        $page = collectionsOpen();
        $page->click(collectionTile('Filigrana'));
        collectionsWaitForCards($page, 2);

        $page->click(collectionsChip('Caixa'));
        waitUntil($page, "document.getElementById('clear-filters').disabled === false");
        expect(collectionsHidden($page, 'collection-grid'))->toBeTrue();

        $page->click('#grid-crumbs [data-crumb-collections]');
        waitUntil($page, "[...document.querySelectorAll('.collection-tile-name')].map(e => e.textContent.trim()).join() === 'Filigrana,Todas as peças'");
        expect(collectionsChecked($page, 'Caixa'))->toBeTrue();
    });

    it('scopes the filter counts to the open collection', function () {
        $page = collectionsOpen();
        $page->click(collectionTile('Bordados'));
        collectionsWaitForCards($page, 1);
        waitUntil($page, "[...document.querySelectorAll('.filter-entry')].find(e => e.textContent.includes('Caixa'))?.querySelector('input').disabled === true");

        expect($page->script("[...document.querySelectorAll('.filter-entry')].find(e => e.textContent.includes('Moldura')).querySelector('.filter-count').textContent"))->toBe('1');
    });

    it('shows the pieces when something is searched', function () {
        $page = collectionsOpen();
        $page->type('#filter-search', 'Joias');
        collectionsWaitForCards($page, 1);

        // The colourway is named after the piece too, so the name is read from the title line.
        $page->assertSeeIn('#product-grid .product-card-line', 'Caixa de Joias');
        expect(collectionsTitle($page))->toBe('Todas as peças');
    });

    it('opens straight on a collection from its link', function () {
        $page = collectionsOpen("/products?collection_id={$this->ids['filigree']['id']}");
        collectionsWaitForCards($page, 2);

        expect(collectionsTitle($page))->toBe('Filigrana');
    });

    it('clears every filter at once', function () {
        $page = collectionsOpen();
        $page->click(collectionTile('Filigrana'));
        collectionsWaitForCards($page, 2);
        $page->click(collectionsChip('Caixa'));
        waitUntil($page, "document.getElementById('clear-filters').disabled === false");

        $page->click('#clear-filters');
        waitUntil($page, "document.getElementById('clear-filters').disabled === true");

        expect(collectionsChecked($page, 'Caixa'))->toBeFalse();
    });
});

describe('with no collections', function () {
    // Nothing to open first, so the page is the pieces alone, as it always was.
    it('shows the pieces straight away, with no breadcrumb', function () {
        makeProduct('Caixa');
        $page = collectionsOpen();

        expect(collectionsCards($page))->toBe(1)
            ->and(collectionsHidden($page, 'grid-crumbs'))->toBeTrue()
            ->and(collectionsHidden($page, 'collection-grid'))->toBeTrue();
    });
});

describe('on a phone', function () {
    beforeEach(function () {
        $this->ids = collectionsSeed();
    });

    it('lays the collections two across, without scrolling sideways', function () {
        $page = collectionsOpen('/products', 390, 780);
        $tops = $page->script("[...document.querySelectorAll('.collection-tile')].map(el => Math.round(el.getBoundingClientRect().top))");

        expect(count(array_unique($tops)))->toBe(2)
            ->and($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse('the catalogue must not scroll sideways');
    });

    it('keeps the filters in a bottom sheet behind the Filtros button', function () {
        $page = collectionsOpen("/products?collection_id={$this->ids['filigree']['id']}", 390, 780);
        collectionsWaitForCards($page, 2);
        expect($page->script("document.getElementById('filter-search').checkVisibility({ visibilityProperty: true })"))->toBeFalse();

        $page->click('#filters-open');
        waitUntil($page, "document.getElementById('catalogue-filters').classList.contains('show')");

        $page->assertVisible('#filter-search')->assertSeeIn('#filters-show', 'Ver 2 peças');
    });

    it('counts the pieces it will show, and closes on "Ver N peças"', function () {
        $page = collectionsOpen("/products?collection_id={$this->ids['filigree']['id']}", 390, 780);
        collectionsWaitForCards($page, 2);
        $page->click('#filters-open');
        waitUntil($page, "document.getElementById('catalogue-filters').classList.contains('show')");

        $page->click(collectionsChip('Caixa'));
        waitUntil($page, "document.getElementById('filters-show').textContent.trim() === 'Ver 2 peças' && document.getElementById('filters-chosen').textContent === '1'");

        $page->click('#filters-show');
        waitUntil($page, "!document.getElementById('catalogue-filters').classList.contains('show')");
        $page->assertVisible('#filters-chosen')->assertSeeIn('#filters-chosen', '1');
    });

    it('clears everything from the sheet', function () {
        $page = collectionsOpen("/products?collection_id={$this->ids['filigree']['id']}&type_id={$this->ids['box']['id']}", 390, 780);
        collectionsWaitForCards($page, 2);
        $page->click('#filters-open');
        waitUntil($page, "document.getElementById('catalogue-filters').classList.contains('show')");

        $page->click('.filters-foot [data-clear-filters]');
        waitUntil($page, "document.getElementById('filters-chosen').hidden === true");

        expect(collectionsChecked($page, 'Caixa'))->toBeFalse();
    });
});
