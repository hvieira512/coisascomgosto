<?php

use Illuminate\Support\Facades\DB;

/*
 * The dashboard's home page answers one question: whether anybody looks at any
 * of this. The tests worth having are about what it says when the numbers are
 * awkward — nothing recorded yet, a quiet week, a first week with nothing to
 * compare against — because those states make a dashboard look broken.
 */

beforeEach(fn () => signIn(makeUser('dash')));

function homeRecord(string $kind, int $daysAgo = 0, array $fields = []): void
{
    DB::table('storefront_events')->insert([
        'kind' => $kind,
        'created_at' => DB::raw('NOW() - INTERVAL '.(int) $daysAgo.' DAY'),
        ...$fields,
    ]);
}

function homePiece(): array
{
    $product = makeProduct('Caixa Redonda');
    $variant = makeVariant($product, makeColorSet('Preto e Dourado', [makeColor('Preto')['id']]));

    return ['product' => $product, 'variant' => $variant];
}

function homeOpen(?int $days = null, int $width = 1280, int $height = 1000)
{
    $page = visit('/dashboard/home'.($days ? "?dias={$days}" : ''))->resize($width, $height);
    $page->page()->waitForSelector('#totals [data-figure] >> nth=0');

    return $page;
}

function homeText($page, string $selector): string
{
    return $page->script('document.querySelector('.json_encode($selector).').innerText');
}

function homeView(array $piece, int $daysAgo = 0): void
{
    homeRecord('view', $daysAgo, ['product_id' => $piece['product']['id']]);
}

describe('the catalogue', function () {
    it('no longer shows events', function () {
        $page = homeOpen();

        $page->assertCount('#upcoming-events', 0);
        expect($page->content())->not->toContain('Próximos eventos');
    });

    it('counts the catalogue in four cards, each a way to its page', function () {
        makeProduct('Caixa Redonda');
        makeCollection('Filigrana');
        $page = homeOpen();
        waitUntil($page, "document.querySelector('[data-stat=products] b').textContent === '1'");

        expect(homeText($page, '#catalogue-line'))->toContain('peça')->toContain('coleção')
            ->and($page->attribute('[data-stat=products]', 'href'))->toBe('/dashboard/products')
            ->and($page->attribute('[data-stat=collections]', 'href'))->toBe('/dashboard/collections');
    });
});

// "Por fazer" lists real gaps, each linked to where it is fixed.
describe('what is left to do', function () {
    it('says nothing when nothing is missing', function () {
        $page = homeOpen();
        usleep(400_000);

        $page->assertMissing('#todo');
    });

    it('names the one piece without a photograph and links to the filtered list', function () {
        makeProduct('Caixa de Garrafa');
        $page = homeOpen();
        waitUntil($page, "!document.getElementById('todo').hidden");

        expect(homeText($page, '#todo'))->toContain('Caixa de Garrafa ainda não tem fotografia')
            ->and($page->attribute('#todo a', 'href'))->toBe('/dashboard/products?fotos=none');
    });

    it('counts several and adds the collections without a cover', function () {
        makeProduct('Caixa de Garrafa');
        makeProduct('Moldura Oval');
        makeCollection('Filigrana');
        makeCollection('Bordados');
        $page = homeOpen();
        waitUntil($page, "!document.getElementById('todo').hidden");

        expect(homeText($page, '#todo'))->toContain('2 peças ainda não têm fotografia')
            ->toContain('Filigrana e Bordados também estão sem capa')
            ->and($page->script("[...document.querySelectorAll('#todo a')].map(a => a.getAttribute('href'))"))
            ->toBe(['/dashboard/products?fotos=none', '/dashboard/collections']);
    });

    it('speaks of covers alone when every piece is photographed', function () {
        makeCollection('Lenços');
        $page = homeOpen();
        waitUntil($page, "!document.getElementById('todo').hidden");

        expect(homeText($page, '#todo'))->toContain('Lenços ainda não tem capa');
    });
});

// The first thing the owners will see. Zeros that cannot say why are a page that
// looks broken.
describe('before anything is recorded', function () {
    it('says counting has not started', function () {
        $page = homeOpen();

        expect(homeText($page, '#totals-none'))->toContain('Ainda não há nada registado')
            ->and($page->script("document.getElementById('totals-defs').checkVisibility()"))
            ->toBeFalse('nothing to define before anything is counted');
        $page->assertNoJavaScriptErrors();
    });

    it('says it once rather than in every panel', function () {
        expect(substr_count(homeOpen()->content(), 'Ainda não há nada registado'))->toBe(1);
    });

    it('has no panel pretending to have data', function () {
        $page = homeOpen();

        foreach (['most-viewed', 'asked-colors', 'top-filters'] as $panel) {
            $page->assertCount("#{$panel} li", 0);
        }
    });

    it('leaves the start date out of the window line', function () {
        expect(homeText(homeOpen(), '#window-line'))->not->toContain('a contar desde');
    });

    it('claims no change on any figure', function () {
        expect(homeText(homeOpen(), '#totals'))->not->toContain('vs. período anterior');
    });
});

describe('with something recorded', function () {
    it('shows the window\'s own totals', function () {
        $piece = homePiece();
        homeView($piece);
        homeView($piece, 40);

        $page = homeOpen(7);

        expect(homeText($page, '[data-figure=views] .dash-figure-value'))->toBe('1');
        $page->assertNoJavaScriptErrors();
    });

    it('takes in more with a wider window', function () {
        $piece = homePiece();
        homeView($piece);
        homeView($piece, 40);

        expect(homeText(homeOpen(90), '[data-figure=views] .dash-figure-value'))->toBe('2');
    });

    it('shows a rise against the previous window', function () {
        $piece = homePiece();
        homeView($piece);
        homeView($piece);
        homeView($piece, 9);

        expect(homeText(homeOpen(7), '#totals'))->toContain('▲ 1 vs. período anterior');
    });

    it('shows a fall too', function () {
        $piece = homePiece();
        homeView($piece);
        foreach (range(1, 4) as $_) {
            homeView($piece, 9);
        }

        expect(homeText(homeOpen(7), '#totals'))->toContain('▼ 3 vs. período anterior');
    });

    it('lists the most viewed piece with both counts', function () {
        $piece = homePiece();
        homeView($piece);
        homeRecord('enquiry', fields: ['product_id' => $piece['product']['id']]);

        expect(homeText(homeOpen(), '#most-viewed li'))->toContain('Caixa Redonda')->toContain('1 pedido');
    });

    // Openings without a single request is a different problem from nobody
    // opening it; the two columns side by side make it visible.
    it('says so for a piece nobody asked about', function () {
        homeView(homePiece());

        expect(homeText(homeOpen(), '#most-viewed li'))->toContain('sem pedidos');
    });

    it('links the piece to it in the catalogue', function () {
        homeView(homePiece());
        $page = homeOpen();

        $page->click('#most-viewed a');

        // The name is percent-encoded, so assert on what the products page made
        // of it rather than on the query string.
        $page->page()->waitForSelector('#product-list li[data-product-id] >> nth=0');
        waitUntil($page, "location.pathname === '/dashboard/products' && location.search.startsWith('?q=')");
        expect($page->value('#filter-q'))->toBe('Caixa Redonda');
    });

    // The overview carries each row's picture; the page used to fetch every piece again for it.
    it('draws each piece\'s picture without asking for the piece', function () {
        homeView(homePiece());
        $page = homeOpen();

        $page->assertPresent('#most-viewed li .dash-row-thumb');
        expect($page->script("performance.getEntriesByType('resource').filter((e) => /\\/api\\/products\\/\\d/.test(e.name)).length"))->toBe(0);
    });

    it('shows a piece deleted since as removed, with nothing to open', function () {
        $piece = homePiece();
        // The beacon stores the name it had, which is what a removed row is listed under.
        homeRecord('view', fields: ['product_id' => $piece['product']['id'], 'product_name' => 'Caixa Redonda']);
        $this->deleteJson("/api/products/{$piece['product']['id']}")->assertOk();
        $page = homeOpen();

        expect(homeText($page, '#most-viewed li'))->toContain('Caixa Redonda')->toContain('peça removida');
        $page->assertCount('#most-viewed a', 0)
            ->assertCount('#most-viewed img', 0)
            ->assertNoJavaScriptErrors();
    });

    it('names the colour asked for', function () {
        $piece = homePiece();
        homeRecord('enquiry', fields: ['product_id' => $piece['product']['id'], 'variant_id' => $piece['variant']['id']]);

        expect(homeText(homeOpen(), '#asked-colors'))->toContain('Preto e Dourado');
    });

    // The page shows how many searches there were and never what they said.
    it('counts a search without quoting it', function () {
        homeRecord('search', fields: ['term' => 'tabuleiro de queijos', 'results' => 0]);
        $page = homeOpen();

        expect(mb_strtolower(homeText($page, '#totals')))->toContain('procuras')
            ->and($page->content())->not->toContain('tabuleiro');
    });

    it('shows the filter group and the option', function () {
        homeRecord('filter', fields: ['facet' => 'type_id', 'facet_id' => makeProductType('Caixa')['id']]);

        expect(homeText(homeOpen(), '#top-filters'))->toContain('Tipo')->toContain('Caixa');
    });

    // Recording has started, so an empty panel is a fact about the period.
    it('says a quiet period is quiet rather than showing a dash', function () {
        homeView(homePiece());

        expect(homeText(homeOpen(), '#asked-colors'))->toContain('Ninguém perguntou por uma cor');
    });
});

// Hugo could not tell what the page was telling him: "O que são as perguntas? O
// que são Vistas?" The labels are the answer, and so is the sentence under them.
describe('the figures say what they count', function () {
    it('shows every figure, named', function () {
        homeRecord('visit');
        homeView(homePiece());

        $labels = homeOpen()->script("[...document.querySelectorAll('#totals [data-figure]')].map(e => e.innerText)");

        expect($labels)->toHaveCount(5);
        $joined = mb_strtolower(implode(' ', $labels));
        foreach (['visitas', 'aberturas de peças', 'peças diferentes', 'pedidos de informação', 'procuras'] as $word) {
            expect($joined)->toContain($word);
        }
    });

    it('explains a visit, an opening and a request, one short definition each', function () {
        homeView(homePiece());
        $page = homeOpen();

        expect(homeText($page, '#totals-defs'))->toContain('abrir a loja')->toContain('Pedir informações')
            ->and($page->script("[...document.querySelectorAll('#totals-defs dt')].map(e => e.textContent)"))
            ->toBe(['Visita', 'Abertura', 'Pedido'])
            ->and($page->script("document.getElementById('totals-none').checkVisibility()"))->toBeFalse();
    });

    it('says since when it counts, under the title', function () {
        homeView(homePiece());

        expect(homeText(homeOpen(), '#window-line'))->toContain('Últimos 7 dias · a contar desde');
    });

    it('tells a visit from an opening', function () {
        foreach (range(1, 3) as $_) {
            homeRecord('visit');
        }
        homeView(homePiece());

        $page = homeOpen();

        expect(homeText($page, '[data-figure=visits] .dash-figure-value'))->toBe('3')
            ->and(homeText($page, '[data-figure=views] .dash-figure-value'))->toBe('1');
    });
});

// A line where there is a shape to see; a figure that stayed at zero draws its
// baseline dashed, so the row does not look unfinished.
describe('the sparklines', function () {
    it('draws a line for a figure with data', function () {
        $piece = homePiece();
        homeView($piece, 2);
        homeView($piece);

        $page = homeOpen();

        expect($page->script("document.querySelectorAll('#totals svg polyline').length"))->toBeGreaterThanOrEqual(1);
        $page->assertNoJavaScriptErrors();
    });

    it('draws nothing when nothing is recorded', function () {
        homeOpen()->assertCount('#totals svg', 0);
    });

    it('draws a dashed baseline for a figure that stayed at zero', function () {
        homeView(homePiece());

        homeOpen()
            ->assertCount('[data-figure=searches] svg', 0)
            ->assertCount('[data-figure=searches] .dash-figure-flat', 1)
            ->assertCount('[data-figure=views] svg', 1);
    });

    it('has one point per day of the window', function () {
        homeView(homePiece());

        $points = homeOpen(30)->script("document.querySelector('#totals svg polyline').getAttribute('points')");

        expect(preg_split('/\s+/', trim($points)))->toHaveCount(30);
    });
});

// Pieces dated before created_at existed all carry the column's arrival date.
// Until a window begins after the earliest of them the phrase is left out, rather
// than reporting that backfill as this week's work.
describe('what is new in the catalogue', function () {
    it('says nothing while it cannot be said', function () {
        homePiece();

        expect(homeText(homeOpen(), '#catalogue-line'))->not->toContain('nova');
    });

    it('counts a new piece once the dates are real', function () {
        $old = makeProduct('Peça antiga');
        DB::table('products')->where('id', $old['id'])->update(['created_at' => DB::raw('NOW() - INTERVAL 60 DAY')]);
        homePiece();

        expect(homeText(homeOpen(7), '#catalogue-line'))->toContain('1 nova');
    });
});

describe('the window selector', function () {
    it('opens on a week', function () {
        expect(homeText(homeOpen(), '[data-days][aria-pressed=true]'))->toBe('7 dias');
    });

    it('puts the choice in the url', function () {
        $page = homeOpen();

        $page->click("[data-days='30']");

        waitUntil($page, "location.href.endsWith('dias=30')");
        expect(homeText($page, '[data-days][aria-pressed=true]'))->toBe('30 dias');
    });

    it('keeps it through a reload', function () {
        $page = homeOpen(90);

        $page->refresh();
        $page->page()->waitForSelector('#totals [data-figure] >> nth=0');

        expect(homeText($page, '[data-days][aria-pressed=true]'))->toBe('90 dias');
    });

    it('says which period under the heading', function () {
        expect(homeText(homeOpen(30), '#window-line'))->toContain('Últimos 30 dias');
    });

    // The toggle sits inside the card whose figures it changes.
    it('lives in the analytics card', function () {
        expect(homeOpen()->script("!!document.querySelector('#totals').closest('.card').querySelector('[data-days]')"))->toBeTrue();
    });

    it('falls back to a week for an invented window', function () {
        expect(homeText(homeOpen(999), '[data-days][aria-pressed=true]'))->toBe('7 dias');
    });
});

it('does not scroll sideways on a phone', function () {
    $page = homeOpen(width: 390, height: 780);

    $page->script('window.scrollTo(300, 0)');

    expect($page->script('window.scrollX'))->toBe(0);
});
