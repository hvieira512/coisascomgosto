<?php

/*
 * The dashboard's home page answers one question: whether anybody looks at any
 * of this. The numbers themselves are AnalyticsApiTest's; these are about what
 * the page does with them: the empty state, the links, what it must never show.
 */

beforeEach(fn () => signIn(makeUser('dash')));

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
    recordEvent('view', $daysAgo, ['product_id' => $piece['product']['id']]);
}

// "Por fazer" lists real gaps, each linked to where it is fixed.
it('counts the pieces without a photograph and the collections without a cover', function () {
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

// The first thing the owners will see. Zeros that cannot say why are a page that
// looks broken.
it('says counting has not started, once, and claims nothing else', function () {
    $page = homeOpen();

    expect(homeText($page, '#totals-none'))->toContain('Ainda não há nada registado')
        ->and($page->script("document.getElementById('totals-defs').checkVisibility()"))
        ->toBeFalse('nothing to define before anything is counted')
        // Once rather than in every panel.
        ->and(substr_count($page->content(), 'Ainda não há nada registado'))->toBe(1)
        // No start date in the window line, and no change on any figure.
        ->and(homeText($page, '#window-line'))->not->toContain('a contar desde')
        ->and(homeText($page, '#totals'))->not->toContain('vs. período anterior');
    // No panel pretending to have data.
    foreach (['most-viewed', 'asked-colors', 'top-filters'] as $panel) {
        $page->assertCount("#{$panel} li", 0);
    }
    $page->assertNoJavaScriptErrors();
});

it('links the most viewed piece to it in the catalogue', function () {
    homeView(pieceWithVariant());
    $page = homeOpen();

    $page->click('#most-viewed a');

    // The name is percent-encoded, so assert on what the products page made
    // of it rather than on the query string.
    $page->page()->waitForSelector('#product-list tr[data-product-id] >> nth=0');
    waitUntil($page, "location.pathname === '/dashboard/products' && location.search.startsWith('?q=')");
    expect($page->value('#filter-q'))->toBe('Caixa Redonda');
});

it('shows a piece deleted since as removed, with nothing to open', function () {
    $piece = pieceWithVariant();
    // The beacon stores the name it had, which is what a removed row is listed under.
    recordEvent('view', fields: ['product_id' => $piece['product']['id'], 'product_name' => 'Caixa Redonda']);
    $this->deleteJson("/api/products/{$piece['product']['id']}")->assertOk();
    $page = homeOpen();

    expect(homeText($page, '#most-viewed li'))->toContain('Caixa Redonda')->toContain('peça removida');
    $page->assertCount('#most-viewed a', 0)
        ->assertCount('#most-viewed img', 0)
        ->assertNoJavaScriptErrors();
});

// The page shows how many searches there were and never what they said.
it('counts a search without quoting it', function () {
    recordEvent('search', fields: ['term' => 'tabuleiro de queijos', 'results' => 0]);
    $page = homeOpen();

    expect(mb_strtolower(homeText($page, '#totals')))->toContain('procuras')
        ->and($page->content())->not->toContain('tabuleiro');
});

it('puts the chosen window in the url', function () {
    $page = homeOpen();

    $page->click('label[for=days-30]');

    waitUntil($page, "location.href.endsWith('dias=30')");
    expect(homeText($page, '[name=days]:checked + label'))->toBe('30 dias');
});

it('says in place when the shop\'s figures would not come, and asks again', function () {
    $page = waitUntil(visit('/dashboard/home')->resize(1280, 900), "document.querySelector('#totals [data-figure]') !== null");
    $page->script(<<<'JS'
        window.realFetch = window.fetch;
        window.fetch = (url, options) => String(url).includes('/analytics')
            ? Promise.reject(new TypeError('offline'))
            : window.realFetch(url, options);
    JS);
    $page->click('label[for=days-30]');

    waitUntil($page, "visible('#totals [data-retry]')");
    $page->assertSeeIn('#totals', 'Não conseguimos abrir os números da loja.');

    $page->script('window.fetch = window.realFetch');
    $page->click('#totals [data-retry]');
    waitUntil($page, "document.querySelector('#totals [data-figure]') !== null");
});
