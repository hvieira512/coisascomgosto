<?php

use App\Models\Product;

/*
 * The product page as the redesign draws it: colour sets as named pills that
 * are radio buttons, sizes as a segmented control, a summary line, a note under
 * the WhatsApp button that says what the message will carry, and on a phone a
 * request button that stays on screen.
 */

beforeEach(function () {
    signIn();

    $wood = makeMaterial('Madeira');
    $this->piece = makeProduct('Caixa Redonda', typeId: makeProductType('Caixa')['id'], materialIds: [$wood['id']]);
    foreach (['Branco e Dourado', 'Azul e Branco'] as $name) {
        makeVariant($this->piece, makeColorSet($name, [makeColor("Cor {$name}", '#2C5FA8')['id']]));
    }

    $this->sizes = array_values(sizes());
    Product::find($this->piece['id'])->sizes()->sync([$this->sizes[0]['id'], $this->sizes[1]['id']]);
});

function productPageOpen(array $piece, int $width = 1280, int $height = 900)
{
    $page = visit("/products/{$piece['id']}")->resize($width, $height);
    waitUntil($page, "document.querySelector('#size-options .segment') !== null");

    return $page;
}

/** A moment after resizing, for the gallery to decide whether it fits to be pinned. */
function pinnedOpen(array $piece, int $height)
{
    $page = visit("/products/{$piece['id']}")->resize(1280, $height);
    waitUntil($page, "document.querySelector('.variant-option') !== null");
    $page->wait(0.3);

    return $page;
}

function productPageNote($page): string
{
    return $page->script("[...document.querySelectorAll('#enquiry-note span')].find(s => s.offsetParent !== null)?.textContent.trim() ?? ''");
}

it('says what the piece is and that its price is asked for, under the name', function () {
    productPageOpen($this->piece)
        ->assertSeeIn('.product-summary', 'Preço sob consulta')
        ->assertSeeIn('.product-meta', 'Caixa')
        ->assertNoJavaScriptErrors();
});

describe('the colour sets', function () {
    it('are named pills over radio buttons, one chosen', function () {
        $page = productPageOpen($this->piece);

        expect($page->script("[...document.querySelectorAll('.variant-option input')].map(i => i.type + ':' + i.checked)"))
            ->toBe(['radio:true', 'radio:false']);
        $page->assertSeeIn('.variant-option >> nth=1', 'Azul e Branco')
            ->assertSeeIn('#variants-block legend', 'Branco e Dourado');
    });

    it('name the one chosen in the legend', function () {
        $page = productPageOpen($this->piece);
        $page->click('.variant-option[title="Azul e Branco"]');

        $page->assertSeeIn('#variants-block legend', 'Azul e Branco');
        expect($page->script("document.querySelector('.variant-option[title=\"Azul e Branco\"] input').checked"))->toBeTrue();
    });

    it('can be chosen from the keyboard', function () {
        $page = productPageOpen($this->piece);
        $page->keys('.variant-option input:checked', 'ArrowRight');

        $page->assertSeeIn('#variants-block legend', 'Azul e Branco');
    });
});

describe('the sizes', function () {
    it('are one segmented control of radios, none chosen until asked', function () {
        $page = productPageOpen($this->piece);

        expect($page->script("[...document.querySelectorAll('#size-options input')].map(i => i.type + ':' + i.checked)"))
            ->toBe(['radio:false', 'radio:false']);
    });

    it('keep one chosen at a time', function () {
        $page = productPageOpen($this->piece);
        $page->click('#size-options .segment >> nth=0');
        $page->click('#size-options .segment >> nth=1');

        expect($page->script("[...document.querySelectorAll('#size-options input')].map(i => i.checked)"))->toBe([false, true]);
    });
});

describe('the WhatsApp request', function () {
    it('says it carries the piece and the colour before a size is chosen', function () {
        $page = productPageOpen($this->piece);

        expect(productPageNote($page))->toBe('Abre o WhatsApp com a peça e a cor já escritas. Sem compromisso: perguntar não é encomendar.');
        expect(urldecode($page->attribute('#enquiry-link', 'href')))
            ->toContain('"Caixa Redonda"')->toContain('em Branco e Dourado')->not->toContain('tamanho');
    });

    it('says it carries the size too once one is chosen, and does', function () {
        $page = productPageOpen($this->piece);
        $page->click('.variant-option[title="Azul e Branco"]');
        $page->click('#size-options .segment >> nth=1');

        expect(productPageNote($page))->toBe('Abre o WhatsApp com a peça, a cor e o tamanho já escritos. Sem compromisso: perguntar não é encomendar.');
        expect(urldecode($page->attribute('#enquiry-link', 'href')))
            ->toContain('em Azul e Branco')->toContain("tamanho {$this->sizes[1]['name']}");
    });

    it('sends the piece\'s own address, in the chosen colour, with the WhatsApp message', function () {
        $page = waitUntil(productPageOpen($this->piece), "document.getElementById('enquiry-link').href.includes('text=')");
        $page->click('.variant-option[title="Azul e Branco"]');
        $blue = $page->script("JSON.parse(document.getElementById('product-data').textContent).variants[1].id");

        expect(urldecode($page->attribute('#enquiry-link', 'href')))
            ->toContain('Olá! Vi no site a peça "Caixa Redonda", em Azul e Branco, e gostava de saber mais.')
            ->toEndWith("/products/{$this->piece['id']}?cor={$blue}");
    });
});

describe('on a phone', function () {
    it('leads with the photograph at full width', function () {
        $page = productPageOpen($this->piece, 390, 844);

        $stage = $page->script("(() => { const b = document.getElementById('gallery-stage').getBoundingClientRect(); return [Math.round(b.width), Math.round(b.top)]; })()");
        $name = $page->script("Math.round(document.getElementById('product-name').getBoundingClientRect().top)");

        expect($stage[0])->toBe(350)->and($stage[1])->toBeLessThan($name);
    });

    it('keeps the request button pinned to the foot of the screen', function () {
        $page = productPageOpen($this->piece, 390, 844);

        $bottom = fn () => $page->script("Math.round(document.getElementById('enquiry-link').getBoundingClientRect().bottom)");
        expect($bottom())->toBeLessThanOrEqual(844);

        $page->script('window.scrollTo(0, 300)');
        $page->wait(0.2);
        expect($bottom())->toBeLessThanOrEqual(844)->toBeGreaterThan(700);
    });

    it('writes the choice under the button', function () {
        $page = productPageOpen($this->piece, 390, 844);
        $page->click('#size-options .segment >> nth=0');

        expect(productPageNote($page))->toBe("Branco e Dourado · {$this->sizes[0]['name']}");
    });

    // The colour as it is drawn on its pill, so the bar says which one without a word to read.
    it('shows the chosen colour\'s dots in the pinned bar', function () {
        $page = productPageOpen($this->piece, 390, 844);
        $page->assertCount('#enquiry-note .enquiry-choice .swatch', 1);

        $page->click('.variant-option[title="Azul e Branco"]');

        expect($page->script("getComputedStyle(document.querySelector('#enquiry-note .swatch')).backgroundColor"))->toBe('rgb(44, 95, 168)');
    });
});

it('says so when the piece does not exist', function () {
    $page = visit('/products/99999');
    waitUntil($page, "!document.getElementById('detail-error').hidden");

    $page->assertSee('Esta peça já não está no catálogo.')->assertMissing('#product-detail');
});

// The back link was always the bare catalogue, so a shopper who had filtered lost the filter.
it('goes back to the catalogue as the shopper left it', function () {
    $page = visit('/products?q=Caixa');
    waitUntil($page, "document.querySelector('a[href=\"/products/{$this->piece['id']}\"]') !== null");
    $page->click("a[href=\"/products/{$this->piece['id']}\"] >> nth=0");
    waitUntil($page, "document.querySelector('.variant-option') !== null");

    $page->assertAttribute('.product-crumb .back-pill', 'href', '/products?q=Caixa');
});

// The note under the pinned button wrapped a long name onto three lines and took the phone's screen with it.
it('keeps the pinned note to one line for a long name on a phone', function () {
    // No colour to name, so the note names the piece.
    $piece = makeProduct('Coração de Mesa com Filigrana Pintada à Mão e Nome Personalizado dos Noivos');

    $page = visit("/products/{$piece['id']}")->resize(320, 700);
    waitUntil($page, "document.querySelector('#enquiry-note .enquiry-choice') !== null");
    $page->assertSeeIn('#enquiry-note', 'Coração de Mesa');

    expect($page->script("Math.round(document.getElementById('enquiry-note').getBoundingClientRect().height)"))->toBeLessThanOrEqual(20);
});

describe('the colour in the address', function () {
    it('follows the chosen colour without adding to the history', function () {
        $page = productPageOpen($this->piece);
        $before = $page->script('history.length');
        $blue = $page->script("JSON.parse(document.getElementById('product-data').textContent).variants[1].id");

        $page->click('.variant-option[title="Azul e Branco"]');

        expect($page->url())->toEndWith("/products/{$this->piece['id']}?cor={$blue}")
            ->and($page->script('history.length'))->toBe($before);
    });

    it('is what the copy button copies, and it says so', function () {
        $page = productPageOpen($this->piece);
        $page->script('navigator.clipboard.writeText = async (text) => { window.copied = text; }');
        $page->click('.variant-option[title="Azul e Branco"]');
        $page->click('#copy-link');

        waitUntil($page, 'window.copied !== undefined');
        expect($page->script('window.copied'))->toBe($page->url());
        $page->assertSeeIn('#copy-link-status', 'Ligação copiada');
    });

    it('turns the copy button into a green tick for two seconds', function () {
        $page = waitUntil(productPageOpen($this->piece), "document.getElementById('enquiry-link').href.includes('text=')");
        $page->script('navigator.clipboard.writeText = async () => {}');
        $page->click('#copy-link');

        waitUntil($page, "document.getElementById('copy-link').classList.contains('is-copied')");
        expect($page->script("document.querySelector('#copy-link use').getAttribute('href')"))->toEndWith('#check');
        $page->assertSeeIn('#copy-link-status', 'Já a pode enviar a quem quiser.');

        waitUntil($page, "!document.getElementById('copy-link').classList.contains('is-copied')");
        expect($page->script("document.querySelector('#copy-link use').getAttribute('href')"))->toEndWith('#link-2');
    });
});

// From md the photograph shares the screen; alone, a tablet's was 728px and pushed the name below the fold.
it('puts the photograph beside the facts on a tablet', function () {
    $page = productPageOpen($this->piece, 768, 1000);
    $box = fn ($id) => $page->script("(() => { const b = document.getElementById('{$id}').getBoundingClientRect(); return [Math.round(b.left), Math.round(b.right), Math.round(b.top)]; })()");

    [, $galleryRight] = $box('gallery-stage');
    [$nameLeft, , $nameTop] = $box('product-name');

    expect($nameLeft)->toBeGreaterThan($galleryRight)->and($nameTop)->toBeLessThan(400);
});

describe('the photograph beside a long column of facts', function () {
    beforeEach(function () {
        $this->long = makeProduct('Caixa Contada', str_repeat('Pintada à mão, camada a camada, e seca ao ar durante uma semana. ', 20));
        makeVariant($this->long);
    });

    it('stays on screen while the facts scroll past', function () {
        $page = pinnedOpen($this->long, 900);
        $page->script('window.scrollTo(0, 400)');
        $page->wait(0.2);

        expect($page->script("Math.round(document.getElementById('gallery-stage').getBoundingClientRect().top)"))->toBe(24);
    });

    // Pinned taller than the screen, the bottom of the strip would be out of reach until the end of the page.
    it('scrolls with the page when it does not fit the screen', function () {
        $page = pinnedOpen($this->long, 600);

        expect($page->script("document.querySelector('.gallery').classList.contains('is-pinned')"))->toBeFalse();
    });
});

// A long name held a card at its own width and pushed the row past a tablet's edge.
it('fits more from the same collection on a tablet, long names and all', function () {
    $filigree = makeCollection('Filigrana');
    $mine = makeProduct('Caixa Pequena');
    makeVariant($mine, makeColorSet('Branco Liso', [makeColor('Liso', '#FFFFFF')['id']], [$filigree['id']]));
    foreach (range(1, 4) as $n) {
        $other = makeProduct("Coração de Mesa com Filigrana Pintada à Mão número {$n}");
        $variant = makeVariant($other, makeColorSet("Cores {$n}", [makeColor("Cor {$n}", '#C9A227')['id']], [$filigree['id']]));
        $this->post("/api/products/{$other['id']}/images/upload", ['variant_id' => $variant['id'], 'file' => photo()], ['Accept' => 'application/json'])->assertCreated();
    }

    $page = visit("/products/{$mine['id']}")->resize(768, 1000);
    $page->assertCount('.alongside .piece-card', 4);

    expect($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse();
});

it('switches the pieces shown below to the collection whose pill is tapped', function (int $width) {
    $filigree = makeCollection('Filigrana');
    $embroidery = makeCollection('Bordados de Viana feitos à mão, em linho e algodão, com pontos de cruz');
    $mine = makeProduct('Caixa Pequena');
    makeVariant($mine, makeColorSet('Branco Liso', [makeColor('Liso', '#FFFFFF')['id']], [$filigree['id'], $embroidery['id']]));
    foreach (['Moldura Filigrana' => $filigree, 'Bastidor Bordado' => $embroidery] as $name => $collection) {
        $other = makeProduct($name);
        $variant = makeVariant($other, makeColorSet("{$name} cores", [makeColor("{$name} cor", '#C9A227')['id']], [$collection['id']]));
        $this->post("/api/products/{$other['id']}/images/upload", ['variant_id' => $variant['id'], 'file' => photo()], ['Accept' => 'application/json'])->assertCreated();
    }

    $page = visit("/products/{$mine['id']}")->resize($width, 900);
    $page->assertSeeIn('.alongside .tab-pane.active', 'Bastidor Bordado');

    // The pill is 32px tall; a tap 5px above it still lands on it.
    expect($page->script("(() => { const pill = document.querySelector('.alongside [role=tablist] .event-year'); pill.scrollIntoView({ block: 'center', behavior: 'instant' }); const box = pill.getBoundingClientRect(); const hit = document.elementFromPoint(box.left + box.width / 2, box.top - 5); return hit === pill; })()"))->toBeTrue();

    $page->click('.alongside [role=tablist] .event-year:not(.active)');
    $page->assertSeeIn('.alongside .tab-pane.active', 'Moldura Filigrana')
        ->assertSeeIn('.alongside .tab-pane.active', 'Ver a coleção Filigrana')
        ->assertNoJavaScriptErrors();
    expect($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse();
})->with([1280, 390]);
