<?php

/*
 * The catalogue is always the pieces. From lg the filters are a sidebar
 * (search, Coleção, Tipo, Material) beside them; below lg a bottom sheet
 * behind the Filtros button. Applied filters show as removable chips, the
 * pieces as a grid or a list, and the state lives in the query string.
 *
 * Every test visits in its own body: a visit() from beforeEach runs before the
 * browser plugin has connected.
 */

beforeEach(function () {
    signIn();

    $wood = makeMaterial('Madeira');
    $cloth = makeMaterial('Tecido');
    $box = makeProductType('Caixa');
    $frame = makeProductType('Moldura');
    $filigree = makeCollection('Filigrana');
    $embroidery = makeCollection('Bordados');

    putInCollection(makeProduct('Caixa Redonda', typeId: $box['id'], materialIds: [$wood['id']]), $filigree);
    putInCollection(makeProduct('Caixa de Joias', typeId: $box['id'], materialIds: [$wood['id']]), $filigree);
    putInCollection(makeProduct('Bastidor', typeId: $frame['id'], materialIds: [$cloth['id']]), $embroidery);
    makeProduct('Peça sem coleção', typeId: $box['id'], materialIds: [$wood['id']]);

    $this->ids = compact('wood', 'cloth', 'box', 'frame', 'filigree', 'embroidery');
});

function catalogueOpen(string $path = '/products', int $width = 1280, int $height = 900)
{
    $page = visit($path)->resize($width, $height);
    waitUntil($page, "document.querySelector('#product-results :is(.product-card, .product-row):not(.product-skeleton)') !== null || !document.getElementById('grid-empty').hidden");
    waitUntil($page, "document.querySelector('.filter-entry:not([hidden]) input') !== null");

    return $page;
}

function catalogueWaitFor($page, int $count): void
{
    waitUntil($page, "!document.getElementById('product-results').hasAttribute('aria-busy') && document.querySelectorAll('#product-results .product-card, #product-results .product-row').length === {$count}");
}

function catalogueOption(string $group, string $name): string
{
    return "[data-group=\"{$group}\"] .filter-entry:has-text(\"{$name}\") >> nth=0";
}

function catalogueNames($page): array
{
    return $page->script("[...document.querySelectorAll('#product-results .product-card-line')].map(e => e.textContent.trim()).sort()");
}

function catalogueTypePills($page): array
{
    return $page->script("[...document.querySelectorAll('#type-pills .type-pill')].map(e => e.textContent.replace(/\\s+/g, ' ').trim() + (e.getAttribute('aria-pressed') === 'true' ? '*' : ''))");
}

it('lists every piece straight away, those in no collection too', function () {
    $page = catalogueOpen();
    catalogueWaitFor($page, 4);

    expect(catalogueNames($page))->toBe(['Bastidor', 'Caixa Redonda', 'Caixa de Joias', 'Peça sem coleção']);
    $page->assertSeeIn('#result-count', '4 peças')
        ->assertSee('Tudo o que fazemos')
        ->assertNoJavaScriptErrors();
});

describe('the sidebar', function () {
    // Within a group the choices add up; between groups they narrow.
    it('adds options of one group and narrows across groups', function () {
        $page = catalogueOpen();
        $page->click(catalogueOption('collection_id', 'Filigrana'));
        catalogueWaitFor($page, 2);
        expect($page->url())->toContain("collection_id={$this->ids['filigree']['id']}");
        $page->click(catalogueOption('collection_id', 'Bordados'));
        catalogueWaitFor($page, 3);
        $page->click(catalogueOption('type_id', 'Moldura'));
        catalogueWaitFor($page, 1);

        expect(catalogueNames($page))->toBe(['Bastidor']);
    });

    it('searches', function () {
        $page = catalogueOpen();
        $page->type('#filter-search', 'Joias');
        catalogueWaitFor($page, 1);

        expect(catalogueNames($page))->toBe(['Caixa de Joias'])
            ->and($page->url())->toContain('q=Joias');
    });

    it('takes a filter back with the browser', function () {
        $page = catalogueOpen();
        $page->click(catalogueOption('type_id', 'Moldura'));
        catalogueWaitFor($page, 1);

        $page->script('history.back()');
        catalogueWaitFor($page, 4);

        expect($page->url())->not->toContain('type_id');
    });

    it('opens on the filters a link names', function () {
        $page = catalogueOpen("/products?collection_id={$this->ids['filigree']['id']}");
        catalogueWaitFor($page, 2);

        expect($page->script("[...document.querySelectorAll('.filter-entry')].find(e => e.textContent.includes('Filigrana')).querySelector('input').checked"))->toBeTrue();
    });
});

describe('the chips', function () {
    it('takes a filter off from its chip', function () {
        $page = catalogueOpen("/products?type_id={$this->ids['frame']['id']}&material_id={$this->ids['cloth']['id']}");
        catalogueWaitFor($page, 1);

        $page->click('#active-filters .filter-chip:has-text("Moldura")');
        waitUntil($page, "document.querySelectorAll('#active-filters .filter-chip').length === 1");

        expect($page->url())->not->toContain('type_id')
            ->and($page->script("[...document.querySelectorAll('.filter-entry')].find(e => e.textContent.includes('Moldura')).querySelector('input').checked"))->toBeFalse();
    });

    it('clears every filter at once', function () {
        $page = catalogueOpen("/products?type_id={$this->ids['box']['id']}&q=Caixa");
        catalogueWaitFor($page, 3);

        $page->click('#clear-filters');
        catalogueWaitFor($page, 4);

        expect($page->script("document.getElementById('active-filters').hidden"))->toBeTrue()
            ->and($page->script("document.getElementById('filter-search').value"))->toBe('')
            ->and($page->script("document.getElementById('clear-filters').hidden"))->toBeTrue();
    });

    it('keeps the keyboard where it was when a chip or the clear button goes', function () {
        $page = catalogueOpen("/products?type_id={$this->ids['box']['id']}&material_id={$this->ids['wood']['id']}&q=Caixa");
        catalogueWaitFor($page, 3);

        $page->keys('#active-filters .filter-chip >> nth=0', 'Enter');
        waitUntil($page, "document.querySelectorAll('#active-filters .filter-chip').length === 2");
        expect($page->script('document.activeElement.classList.contains("filter-chip")'))->toBeTrue();

        $page->keys('#clear-filters', 'Enter');
        waitUntil($page, "document.getElementById('active-filters').hidden");
        expect($page->script('document.activeElement.id'))->toBe('filter-search');
    });
});

it('switches to a list of rows and remembers it', function () {
    $page = catalogueOpen();
    catalogueWaitFor($page, 4);

    $page->click('label[for="view-list"]');
    waitUntil($page, "document.querySelectorAll('#product-results .product-row').length === 4");
    expect($page->script("[...document.querySelectorAll('.product-row .list-row-sub')].map(e => e.textContent).sort()[0]"))->toBe('Caixa · Madeira')
        ->and($page->script("localStorage.getItem('ccg-catalogue-view')"))->toBe('list');

    $page->refresh();
    waitUntil($page, "document.querySelectorAll('#product-results .product-row').length === 4");
    expect($page->script("document.getElementById('view-list').checked"))->toBeTrue();
});

describe('while the pieces load', function () {
    it('shows card skeletons in the grid, then the cards', function () {
        $page = catalogueOpen();
        catalogueWaitFor($page, 4);
        // Holds every product listing back, so the skeleton has time to show.
        $page->script(<<<'JS'
            const real = window.fetch;
            window.fetch = (url, options) => String(url).includes('/api/products/?')
                ? new Promise((done) => setTimeout(() => done(real(url, options)), 1500))
                : real(url, options);
        JS);

        $page->click(catalogueOption('type_id', 'Moldura'));
        waitUntil($page, "document.querySelectorAll('#product-results .product-card.product-skeleton').length > 0");

        catalogueWaitFor($page, 1);
        expect($page->script("document.querySelectorAll('.product-skeleton').length"))->toBe(0);
    });

    it('says when the pieces would not come, and tries again when asked', function () {
        $page = catalogueOpen();
        $page->script(<<<'JS'
            window.realFetch = window.fetch;
            window.fetch = (url, options) => String(url).includes('/api/products/?')
                ? Promise.reject(new TypeError('offline'))
                : window.realFetch(url, options);
        JS);
        $page->type('#filter-search', 'caixa');

        waitUntil($page, "!document.getElementById('results-retry').hidden");
        $page->assertSeeIn('#grid-empty h2', 'Não conseguimos mostrar as peças agora.');

        $page->script('window.fetch = window.realFetch');
        $page->click('#results-retry');
        waitUntil($page, "document.getElementById('grid-empty').hidden && document.querySelector('#product-results .product-card:not(.product-skeleton)') !== null");
    });
});

describe('on a phone', function () {
    it('keeps the filters in a bottom sheet behind the Filtros button', function () {
        $page = catalogueOpen('/products', 390, 780);
        catalogueWaitFor($page, 4);
        expect($page->script("document.getElementById('filter-search').checkVisibility({ visibilityProperty: true })"))->toBeFalse();

        $page->click('#filters-open');
        waitUntil($page, "document.getElementById('catalogue-filters').classList.contains('show')");

        $page->assertVisible('#filter-search')->assertSeeIn('#filters-show', 'Ver 4 peças');
    });

    it('counts the pieces it will show, and closes on "Ver N peças"', function () {
        $page = catalogueOpen('/products', 390, 780);
        catalogueWaitFor($page, 4);
        $page->click('#filters-open');
        waitUntil($page, "document.getElementById('catalogue-filters').classList.contains('show')");

        $page->click(catalogueOption('collection_id', 'Filigrana'));
        waitUntil($page, "document.getElementById('filters-show').textContent.trim() === 'Ver 2 peças' && document.getElementById('filters-chosen').textContent === '1'");

        $page->click('#filters-show');
        waitUntil($page, "!document.getElementById('catalogue-filters').classList.contains('show')");
        $page->assertVisible('#filters-chosen')->assertSeeIn('#filters-chosen', '1');
    });

    it('filters by type in one tap from the row of pills', function () {
        $page = catalogueOpen('/products', 390, 780);
        catalogueWaitFor($page, 4);
        waitUntil($page, "document.querySelectorAll('#type-pills .type-pill[aria-pressed]').length === 3");
        expect(catalogueTypePills($page))->toBe(['Todas*', 'Caixa 3', 'Moldura 1']);

        $page->click('#type-pills .type-pill:has-text("Moldura")');
        catalogueWaitFor($page, 1);
        expect($page->url())->toContain("type_id={$this->ids['frame']['id']}")
            ->and(catalogueTypePills($page))->toBe(['Todas', 'Caixa 3', 'Moldura 1*']);

        $page->click('#type-pills .type-pill:has-text("Todas")');
        catalogueWaitFor($page, 4);
        expect($page->url())->not->toContain('type_id')
            ->and(catalogueTypePills($page))->toBe(['Todas*', 'Caixa 3', 'Moldura 1']);
    });
});

it('says what was searched for when nothing matches, and offers to clear it', function () {
    $page = catalogueOpen("/products?type_id={$this->ids['box']['id']}&q=nada");
    waitUntil($page, "!document.getElementById('grid-empty').hidden");

    $page->assertSeeIn('#grid-empty h2', 'Não encontrámos “nada”.')
        ->assertSeeIn('#grid-empty', 'Experimente outra palavra, ou pergunte-nos: muitas peças fazem-se por medida.');

    $page->click('#grid-empty [data-clear-filters]');
    catalogueWaitFor($page, 4);
    expect($page->url())->not->toContain('?')
        ->and($page->script("document.getElementById('grid-empty').hidden"))->toBeTrue()
        ->and($page->script('document.activeElement.id'))->toBe('result-count');
});

it('counts the pieces above and says the page below, with words on the arrows from lg', function () {
    foreach (range(1, 10) as $n) {
        makeProduct("Peça {$n}");
    }
    $page = catalogueOpen();
    catalogueWaitFor($page, 12);

    expect($page->script("document.getElementById('result-count').textContent"))->toBe('14 peças')
        ->and($page->script("document.getElementById('page-status').textContent"))->toBe('Página 1 de 2')
        ->and($page->script("[...document.querySelectorAll('.page-word')].filter(e => e.checkVisibility()).map(e => e.textContent)"))->toBe(['Anterior', 'Seguinte']);

    $page->resize(390, 780);
    expect($page->script("[...document.querySelectorAll('.page-word')].some(e => e.checkVisibility())"))->toBeFalse();
});
