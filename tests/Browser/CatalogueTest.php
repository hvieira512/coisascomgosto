<?php

use App\Models\Product;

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

function catalogueChips($page): array
{
    return $page->script("[...document.querySelectorAll('#active-filters .filter-chip')].map(e => e.textContent.replace(/\\s+/g, ' ').trim())");
}

describe('the pieces', function () {
    it('lists every piece straight away, those in no collection too', function () {
        $page = catalogueOpen();
        catalogueWaitFor($page, 4);

        expect(catalogueNames($page))->toBe(['Bastidor', 'Caixa Redonda', 'Caixa de Joias', 'Peça sem coleção']);
        $page->assertSeeIn('#result-count', '4 peças')
            ->assertSee('Tudo o que fazemos')
            ->assertNoJavaScriptErrors();
    });

    it('fetches the first row of photographs at once, and leaves their names to the link', function () {
        foreach (['Bastidor', 'Caixa Redonda', 'Caixa de Joias'] as $i => $name) {
            $variant = Product::where('name', $name)->first()->variants()->first();
            $this->post("/api/products/{$variant->product_id}/images/upload", ['variant_id' => $variant->id, 'file' => photo("p{$i}.jpg")], ['Accept' => 'application/json'])->assertCreated();
        }

        $page = catalogueOpen();
        catalogueWaitFor($page, 4);

        expect($page->script("[...document.querySelectorAll('#product-results img')].map(i => [i.getAttribute('fetchpriority'), i.getAttribute('loading'), i.alt])"))
            ->toBe([['high', null, ''], ['high', null, ''], [null, 'lazy', '']]);
    });

    it('offers the collections, types and materials with their counts', function () {
        $page = catalogueOpen();

        $count = fn (string $group, string $name) => $page->script("[...document.querySelectorAll('[data-group=\"{$group}\"] .filter-entry')].find(e => e.textContent.includes('{$name}')).querySelector('.filter-count').textContent");
        expect($count('collection_id', 'Filigrana'))->toBe('2')
            ->and($count('type_id', 'Caixa'))->toBe('3')
            ->and($count('material_id', 'Tecido'))->toBe('1');
    });

    it('hides an option with nothing behind it', function () {
        makeProductType('Tipo vazio');
        $page = catalogueOpen();

        expect($page->script("[...document.querySelectorAll('.filter-entry')].find(e => e.textContent.includes('Tipo vazio')).hidden"))->toBeTrue();
    });

    it('shows a photograph once it has loaded', function () {
        $piece = Product::firstWhere('name', 'Caixa Redonda');
        attachPhoto($piece->id, $piece->variants()->value('id'), '/static/img/hero-lid.jpg');

        $page = catalogueOpen();
        waitUntil($page, "document.querySelector('#product-results img.fade-in')?.classList.contains('is-loaded')");
        expect($page->script("getComputedStyle(document.querySelector('#product-results img.fade-in')).opacity"))->toBe('1');
    });
});

describe('the sidebar', function () {
    it('filters by collection', function () {
        $page = catalogueOpen();
        $page->click(catalogueOption('collection_id', 'Filigrana'));
        catalogueWaitFor($page, 2);

        expect($page->url())->toContain("collection_id={$this->ids['filigree']['id']}")
            ->and(catalogueNames($page))->toBe(['Caixa Redonda', 'Caixa de Joias']);
    });

    it('filters by type', function () {
        $page = catalogueOpen();
        $page->click(catalogueOption('type_id', 'Moldura'));
        catalogueWaitFor($page, 1);

        expect(catalogueNames($page))->toBe(['Bastidor']);
    });

    it('filters by material', function () {
        $page = catalogueOpen();
        $page->click(catalogueOption('material_id', 'Madeira'));
        catalogueWaitFor($page, 3);

        expect($page->url())->toContain("material_id={$this->ids['wood']['id']}");
    });

    // Within a group the choices add up; between groups they narrow.
    it('adds options of one group and narrows across groups', function () {
        $page = catalogueOpen();
        $page->click(catalogueOption('collection_id', 'Filigrana'));
        catalogueWaitFor($page, 2);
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
});

describe('the chips', function () {
    it('shows each filter as a chip, named', function () {
        $page = catalogueOpen("/products?type_id={$this->ids['box']['id']}&collection_id={$this->ids['filigree']['id']}");
        waitUntil($page, "document.querySelectorAll('#active-filters .filter-chip').length === 2 && !document.getElementById('active-filters').textContent.includes('#')");

        expect(catalogueChips($page))->toBe(['Coleção Filigrana', 'Tipo Caixa']);
    });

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

    it('leaves room between the chips and the empty notice', function () {
        $page = catalogueOpen("/products?type_id={$this->ids['box']['id']}&material_id={$this->ids['cloth']['id']}");
        waitUntil($page, "!document.getElementById('grid-empty').hidden");

        $gap = $page->script("document.getElementById('grid-empty').getBoundingClientRect().top - document.getElementById('active-filters').getBoundingClientRect().bottom");
        expect($gap)->toBeGreaterThanOrEqual(16);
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

    it('keeps the keyboard on the catalogue when the page changes', function () {
        foreach (range(1, 10) as $n) {
            makeProduct("Peça {$n}");
        }
        $page = catalogueOpen();
        catalogueWaitFor($page, 12);

        $page->keys('[aria-label="Página 2"]', 'Enter');
        catalogueWaitFor($page, 2);
        expect($page->script('document.activeElement.id'))->toBe('result-count');
    });
});

describe('grid or list', function () {
    it('opens as a grid, three across', function () {
        $page = catalogueOpen('/products', 1440, 900);
        catalogueWaitFor($page, 4);

        $tops = $page->script("[...document.querySelectorAll('#product-results .product-card')].slice(0, 3).map(el => Math.round(el.getBoundingClientRect().top))");
        expect(count(array_unique($tops)))->toBe(1)
            ->and($page->script("document.getElementById('view-grid').checked"))->toBeTrue();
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

    it('goes back to the grid', function () {
        $page = catalogueOpen();
        catalogueWaitFor($page, 4);
        $page->click('label[for="view-list"]');
        waitUntil($page, "document.querySelectorAll('#product-results .product-row').length === 4");

        $page->click('label[for="view-grid"]');
        waitUntil($page, "document.querySelectorAll('#product-results .product-card').length === 4");
        expect($page->script("localStorage.getItem('ccg-catalogue-view')"))->toBe('grid');
    });
});

describe('while the pieces load', function () {
    // Holds every product listing back, so the skeleton has time to show.
    function catalogueSlowDown($page, int $ms = 1500): void
    {
        $page->script(<<<JS
            const real = window.fetch;
            window.fetch = (url, options) => String(url).includes('/api/products/?')
                ? new Promise((done) => setTimeout(() => done(real(url, options)), {$ms}))
                : real(url, options);
        JS);
    }

    it('shows card skeletons in the grid, then the cards', function () {
        $page = catalogueOpen();
        catalogueWaitFor($page, 4);
        catalogueSlowDown($page);

        $page->click(catalogueOption('type_id', 'Moldura'));
        waitUntil($page, "document.querySelectorAll('#product-results .product-card.product-skeleton').length > 0");

        catalogueWaitFor($page, 1);
        expect($page->script("document.querySelectorAll('.product-skeleton').length"))->toBe(0);
    });

    it('shows row skeletons in the list', function () {
        $page = catalogueOpen();
        catalogueWaitFor($page, 4);
        $page->click('label[for="view-list"]');
        waitUntil($page, "document.querySelectorAll('#product-results .product-row').length === 4");
        catalogueSlowDown($page);

        $page->click(catalogueOption('type_id', 'Moldura'));
        waitUntil($page, "document.querySelectorAll('#product-results .product-row.product-skeleton').length === 4");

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

describe('old links', function () {
    it('opens on a collection from its link', function () {
        $page = catalogueOpen("/products?collection_id={$this->ids['filigree']['id']}");
        catalogueWaitFor($page, 2);

        expect($page->script("[...document.querySelectorAll('.filter-entry')].find(e => e.textContent.includes('Filigrana')).querySelector('input').checked"))->toBeTrue();
    });

    it('opens on a type, as the landing page tiles link', function () {
        $page = catalogueOpen("/products?type_id={$this->ids['frame']['id']}");
        catalogueWaitFor($page, 1);

        expect(catalogueNames($page))->toBe(['Bastidor']);
    });

    it('opens on a material and a search', function () {
        $page = catalogueOpen("/products?material_id={$this->ids['wood']['id']}&q=Joias");
        catalogueWaitFor($page, 1);

        expect($page->script("document.getElementById('filter-search').value"))->toBe('Joias');
    });

    it('falls back to the last page when the link names one past it', function () {
        $page = catalogueOpen("/products?type_id={$this->ids['box']['id']}&page=3");
        catalogueWaitFor($page, 3);

        expect($page->url())->not->toContain('page=')
            ->and($page->script("document.getElementById('result-count').textContent"))->toBe('3 peças');
    });

    it('drops an id that is not a number rather than showing a chip that filters nothing', function () {
        $page = catalogueOpen("/products?type_id=abc&material_id={$this->ids['cloth']['id']}");
        catalogueWaitFor($page, 1);

        expect(catalogueChips($page))->toBe(['Material Tecido']);
    });

    it('ignores the old all=1', function () {
        $page = catalogueOpen('/products?all=1');
        catalogueWaitFor($page, 4);

        expect($page->script("document.getElementById('active-filters').hidden"))->toBeTrue();
    });
});

describe('on a phone', function () {
    it('lays the pieces two across, without scrolling sideways', function () {
        $page = catalogueOpen('/products', 390, 780);
        catalogueWaitFor($page, 4);
        $tops = $page->script("[...document.querySelectorAll('#product-results .product-card')].slice(0, 2).map(el => Math.round(el.getBoundingClientRect().top))");

        expect(count(array_unique($tops)))->toBe(1)
            ->and($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse('the catalogue must not scroll sideways');
    });

    it('wraps a name or a search with no break in it, in the grid and the list', function () {
        $long = 'Supercalifragilisticexpialidociouscoraçãodeviana';
        makeProduct($long);
        $page = catalogueOpen('/products?q='.urlencode($long), 320, 780);
        catalogueWaitFor($page, 1);
        expect($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse('a long name must not push the grid sideways');

        $page->click('label[for="view-list"]');
        waitUntil($page, "document.querySelectorAll('#product-results .product-row').length === 1");
        expect($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse('a long name must not push the list sideways');
    });

    it('keeps the filters in a bottom sheet behind the Filtros button', function () {
        $page = catalogueOpen('/products', 390, 780);
        catalogueWaitFor($page, 4);
        expect($page->script("document.getElementById('filter-search').checkVisibility({ visibilityProperty: true })"))->toBeFalse();

        $page->click('#filters-open');
        waitUntil($page, "document.getElementById('catalogue-filters').classList.contains('show')");

        $page->assertVisible('#filter-search')->assertSeeIn('#filters-show', 'Ver 4 peças');
    });

    it('stops the sheet short of the top, so the page shows behind it', function () {
        $page = catalogueOpen('/products', 390, 780);
        catalogueWaitFor($page, 4);
        $page->script("document.querySelector('#catalogue-filters .filter-options').insertAdjacentHTML('beforeend', '<p style=\"height:2000px\"></p>')");

        $page->click('#filters-open');
        waitUntil($page, "document.getElementById('catalogue-filters').classList.contains('show')");
        expect($page->script("document.getElementById('catalogue-filters').getBoundingClientRect().height"))->toBeLessThanOrEqual(780 * 0.9);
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

    it('clears everything from the sheet', function () {
        $page = catalogueOpen("/products?type_id={$this->ids['box']['id']}", 390, 780);
        catalogueWaitFor($page, 3);
        $page->click('#filters-open');
        waitUntil($page, "document.getElementById('catalogue-filters').classList.contains('show')");

        $page->click('.filters-foot [data-clear-filters]');
        waitUntil($page, "document.getElementById('filters-chosen').hidden === true");
        catalogueWaitFor($page, 4);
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

    it('keeps the pills to phones and tablets', function () {
        $page = catalogueOpen();
        catalogueWaitFor($page, 4);

        expect($page->script("document.getElementById('type-pills').checkVisibility()"))->toBeFalse();
    });

    it('names the type under each card', function () {
        $page = catalogueOpen('/products', 390, 780);
        catalogueWaitFor($page, 4);

        expect($page->script("[...document.querySelectorAll('.product-card-type')].map(e => e.checkVisibility() ? e.textContent : '').sort()"))
            ->toBe(['Caixa', 'Caixa', 'Caixa', 'Moldura']);
    });

    it('shows a row\'s first colourway whole, and leaves its sizes for the computer', function () {
        $sizes = sizes();
        $piece = makeProduct('Bola', typeId: $this->ids['box']['id'], materialIds: [$this->ids['wood']['id']]);
        Product::find($piece['id'])->sizes()->sync([$sizes['Pequeno']['id'], $sizes['Médio']['id']]);
        // The longest colourway the shop has.
        putInCollection($piece, $this->ids['filigree'], 'Azul-marinho e Dourado');
        putInCollection($piece, $this->ids['filigree'], 'Branco');

        $page = catalogueOpen('/products?q=Bola', 390, 780);
        $page->click('label[for="view-list"]');
        waitUntil($page, "document.querySelectorAll('#product-results .product-row').length === 1");

        $name = '#product-results .product-row .color-set-name';
        expect($page->script("document.querySelector('{$name}').textContent.trim()"))->toBe('Azul-marinho e Dourado')
            ->and($page->script("document.querySelector('{$name}').scrollWidth <= document.querySelector('{$name}').clientWidth"))->toBeTrue('the colourway must not be cut short')
            ->and($page->script("document.querySelector('#product-results .list-row-sub').innerText"))->toBe('Caixa · Madeira');

        $page->resize(1280, 900);
        expect($page->script("document.querySelector('#product-results .list-row-sub').innerText"))->toBe('Caixa · Madeira · Pequeno, Médio');
    });
});

function catalogueTypePills($page): array
{
    return $page->script("[...document.querySelectorAll('#type-pills .type-pill')].map(e => e.textContent.replace(/\\s+/g, ' ').trim() + (e.getAttribute('aria-pressed') === 'true' ? '*' : ''))");
}

describe('when nothing matches', function () {
    it('says what was searched for and offers to clear it', function () {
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

    it('says the filters match nothing when there is no search', function () {
        $page = catalogueOpen("/products?type_id={$this->ids['box']['id']}&material_id={$this->ids['cloth']['id']}");
        waitUntil($page, "!document.getElementById('grid-empty').hidden");

        $page->assertSeeIn('#grid-empty h2', 'Nenhuma peça junta estes filtros.')
            ->assertVisible('#grid-empty [data-clear-filters]');
    });

    it('comforts an empty search and offers to ask', function () {
        $page = catalogueOpen();
        $page->type('#filter-search', 'azulejo');

        waitUntil($page, "!document.getElementById('grid-empty').hidden");
        $page->assertSeeIn('#grid-empty h2', 'Não encontrámos “azulejo”.')
            ->assertSeeIn('#grid-empty', 'muitas peças fazem-se por medida');
        expect($page->script("!document.getElementById('empty-ask').hidden"))->toBeTrue();
    });
});

describe('a piece with no photograph', function () {
    it('shows the house calm blue and says the photograph is coming', function () {
        $page = catalogueOpen();
        catalogueWaitFor($page, 4);
        $tile = '#product-results .product-card .product-placeholder';

        expect($page->script("document.querySelector('{$tile}').getAttribute('style')"))->toBeNull()
            ->and($page->script("getComputedStyle(document.querySelector('{$tile}')).backgroundColor"))->toBe('rgb(230, 236, 246)')
            ->and($page->script("(s => [s.display, s.alignItems, s.justifyContent, s.containerType])(getComputedStyle(document.querySelector('{$tile}')))"))
            ->toBe(['flex', 'center', 'center', 'inline-size'])
            ->and($page->script("document.querySelector('{$tile} .product-placeholder-note').textContent"))->toBe('Fotografia em breve');

        $page->click('label[for="view-list"]');
        waitUntil($page, "document.querySelectorAll('#product-results .product-row').length === 4");
        expect($page->script("document.querySelector('.list-row-thumb .product-placeholder-note').checkVisibility()"))->toBeFalse();
    });
});

describe('paging', function () {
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
});

describe('the sidebar on a short screen', function () {
    it('stays beside the pieces and scrolls its own options', function () {
        $page = catalogueOpen('/products', 1280, 600);
        catalogueWaitFor($page, 4);
        // More options than a 600px screen has room for.
        $page->script("document.querySelector('[data-facet=\"materials\"]').insertAdjacentHTML('beforeend', '<p style=\"height:900px\"></p>')");

        $page->script('window.scrollTo(0, 400)');
        waitUntil($page, 'Math.round(document.querySelector(".filters").getBoundingClientRect().top) === 24');

        expect($page->script('document.querySelector(".filters").getBoundingClientRect().bottom <= window.innerHeight'))->toBeTrue('the whole sidebar must be on screen')
            ->and($page->script("(g => g.scrollHeight > g.clientHeight && getComputedStyle(g).overflowY === 'auto')(document.getElementById('filter-groups'))"))->toBeTrue('the options must scroll inside the sidebar');
    });
});
