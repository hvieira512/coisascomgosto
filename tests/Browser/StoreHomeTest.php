<?php

/*
 * The landing page as the redesign draws it: a 5:4 hero photograph with a pill
 * naming the piece, the families as white cards with the name under the photo,
 * a "Ver tudo" card, the craft as cards and a white footer of labelled rows.
 */

beforeEach(function () {
    signIn();

    $box = makeProductType('Caixa');
    $this->piece = makeProduct('Caixa Redonda Filigrana', typeId: $box['id']);
    makeProduct('Caixa de Joias', typeId: $box['id']);
});

function storeHomeOpen(int $width = 1440, int $height = 900)
{
    $page = visit('/')->resize($width, $height);
    waitUntil($page, "document.querySelector('.hero-photo').complete");

    return $page;
}

it('frames the hero photograph at 5:4 with rounded corners', function () {
    $page = storeHomeOpen();

    $shape = $page->script("(() => { const img = document.querySelector('.hero-photo'); const b = img.getBoundingClientRect(); return [Math.round(b.width / b.height * 100), getComputedStyle(img).borderTopLeftRadius]; })()");

    expect($shape)->toBe([125, '28px']);
    $page->assertNoJavaScriptErrors();
});

it('names the piece in the photograph and links to it', function () {
    storeHomeOpen()
        ->assertSeeIn('.hero-figure .photo-pill', 'Caixa Redonda Filigrana')
        ->assertAttribute('.hero-figure a.photo-pill', 'href', "/products/{$this->piece['id']}");
});

it('draws each family as a white card with its name under the photograph', function () {
    $page = storeHomeOpen();

    $card = $page->script(<<<'JS'
        (() => {
            const card = document.querySelector('#pecas .photo-card:not(.photo-card-all)');
            const media = card.querySelector('.photo-card-media').getBoundingClientRect();
            const name = card.querySelector('.photo-card-name').getBoundingClientRect();
            return [getComputedStyle(card).backgroundColor, name.top >= media.bottom, card.querySelector('.photo-card-name').textContent.trim()];
        })()
        JS);

    expect($card)->toBe(['rgb(255, 255, 255)', true, 'Caixa']);
    $page->assertSeeIn('#pecas .photo-card-sub >> nth=0', '2 peças');
});

it('ends the families with "Ver tudo", counting the catalogue', function () {
    storeHomeOpen()
        ->assertSeeIn('.photo-card-all', 'Ver tudo')
        ->assertSeeIn('.photo-card-all', 'O catálogo, 2 peças')
        ->assertAttribute('.photo-card-all', 'href', '/products');
});

it('lays the three craft steps out as cards', function () {
    $page = storeHomeOpen();

    expect($page->script("[...document.querySelectorAll('#oficio .craft-step')].map(c => getComputedStyle(c).backgroundColor)"))
        ->toBe(array_fill(0, 3, 'rgb(255, 255, 255)'));
});

it('closes on a white footer whose rows name each way to reach the shop', function () {
    $page = storeHomeOpen();

    expect($page->script("getComputedStyle(document.getElementById('contacts')).backgroundColor"))->toBe('rgb(255, 255, 255)')
        ->and($page->script("[...document.querySelectorAll('#contacts .list-row-sub')].map(e => e.textContent.trim())"))
        ->toBe(['WhatsApp', 'E-mail', 'Instagram', 'Facebook']);
});

// One canvas down the page; nothing sits on the darker beige.
it('keeps one background from top to bottom', function () {
    $page = storeHomeOpen();

    expect($page->script("[...document.querySelectorAll('main section, main header')].map(s => getComputedStyle(s).backgroundColor).filter(c => c !== 'rgba(0, 0, 0, 0)')"))->toBe([]);
});

it('stacks the hero on a phone: words, photograph, then the two ways in', function () {
    $page = storeHomeOpen(390, 844);

    $tops = $page->script("['.hero-text', '.hero-figure', '.hero-actions'].map(s => Math.round(document.querySelector(s).getBoundingClientRect().top))");
    expect($tops[0])->toBeLessThan($tops[1])
        ->and($tops[1])->toBeLessThan($tops[2])
        ->and($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse();
});

it('answers a missing page with one white card and the two ways back', function () {
    $page = visit('/nao-existe');

    $page->assertSeeIn('.error-card', 'Erro 404')
        ->assertSeeIn('.error-card h1', 'Página não encontrada')
        ->assertAttribute('.error-card .btn-primary', 'href', '/products')
        ->assertAttribute('.error-card .btn-secondary', 'href', '/');
    expect($page->script("getComputedStyle(document.querySelector('.error-card')).backgroundColor"))->toBe('rgb(255, 255, 255)');
});
