<?php

/*
 * The storefront in the warm voice, in the browser: what the WhatsApp message
 * carries, how a copied link and a failed catalogue answer, and the home
 * page's questions.
 */

use App\Models\Contact;

beforeEach(function () {
    signIn();
    Contact::updateOrCreate(['id' => 1], ['whatsapp' => '939320334']);
    $this->piece = makeProduct('Caixa Redonda');
    foreach (['Branco e Dourado', 'Azul e Branco'] as $name) {
        makeVariant($this->piece, makeColorSet($name, [makeColor("Cor {$name}", '#2C5FA8')['id']]));
    }
});

function warmStorePiece(array $piece)
{
    return waitUntil(visit("/products/{$piece['id']}")->resize(1280, 900), "document.getElementById('enquiry-link').href.includes('text=')");
}

it('sends the piece\'s own address, in the chosen colour, with the WhatsApp message', function () {
    $page = warmStorePiece($this->piece);
    $page->click('.variant-option[title="Azul e Branco"]');
    $blue = $page->script("JSON.parse(document.getElementById('product-data').textContent).variants[1].id");

    expect(urldecode($page->attribute('#enquiry-link', 'href')))
        ->toContain('Olá! Vi no site a peça "Caixa Redonda", em Azul e Branco, e gostava de saber mais.')
        ->toEndWith("/products/{$this->piece['id']}?cor={$blue}");
});

it('turns the copy button into a green tick for two seconds', function () {
    $page = warmStorePiece($this->piece);
    $page->script('navigator.clipboard.writeText = async () => {}');
    $page->click('#copy-link');

    waitUntil($page, "document.getElementById('copy-link').classList.contains('is-copied')");
    expect($page->script("document.querySelector('#copy-link use').getAttribute('href')"))->toEndWith('#check');
    $page->assertSeeIn('#copy-link-status', 'Já a pode enviar a quem quiser.');

    waitUntil($page, "!document.getElementById('copy-link').classList.contains('is-copied')");
    expect($page->script("document.querySelector('#copy-link use').getAttribute('href')"))->toEndWith('#link-2');
});

describe('the catalogue', function () {
    function warmStoreCatalogue()
    {
        return waitUntil(visit('/products')->resize(1280, 900), "document.querySelector('#product-results .product-card:not(.product-skeleton)') !== null");
    }

    it('comforts an empty search and offers to ask', function () {
        $page = warmStoreCatalogue();
        $page->type('#filter-search', 'azulejo');

        waitUntil($page, "!document.getElementById('grid-empty').hidden");
        $page->assertSeeIn('#grid-empty h2', 'Não encontrámos “azulejo”.')
            ->assertSeeIn('#grid-empty', 'muitas peças fazem-se por medida');
        expect($page->script("!document.getElementById('empty-ask').hidden"))->toBeTrue();
    });

    it('says when the pieces would not come, and tries again when asked', function () {
        $page = warmStoreCatalogue();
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

    it('shows a photograph once it has loaded', function () {
        $this->postJson("/api/products/{$this->piece['id']}/images", [
            'url' => '/static/img/hero-lid.jpg', 'variant_id' => $this->getJson("/api/products/{$this->piece['id']}")->json('variants.0.id'),
        ])->assertCreated();

        $page = warmStoreCatalogue();
        waitUntil($page, "document.querySelector('#product-results img.fade-in')?.classList.contains('is-loaded')");
        expect($page->script("getComputedStyle(document.querySelector('#product-results img.fade-in')).opacity"))->toBe('1');
    });
});

it('keeps one answer open at a time on the home page', function () {
    $page = waitUntil(visit('/')->resize(1280, 900), "document.querySelectorAll('#perguntas details').length === 8");

    $page->click('#perguntas details:nth-of-type(1) summary');
    $page->click('#perguntas details:nth-of-type(2) summary');

    expect($page->script("[...document.querySelectorAll('#perguntas details')].map(d => d.open)"))
        ->toBe([false, true, false, false, false, false, false, false]);
});
