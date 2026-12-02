<?php

/*
 * The product page arrives drawn. It used to be filled in by its script after
 * an API call, and on a slow phone everything under the photograph jumped.
 */

beforeEach(function () {
    signIn();

    $this->wood = makeMaterial('Madeira');
    $this->filigree = makeCollection('Filigrana');
    $this->type = makeProductType('Caixa');
    $this->piece = makeProduct('Caixa Redonda', 'Com a filigrana na tampa.', $this->type['id'], [$this->wood['id'], makeMaterial('Tecido')['id']]);
    makeVariant($this->piece, makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']], [$this->filigree['id']]));
    makeVariant($this->piece, makeColorSet('Azul e Branco', [makeColor('Azul', '#2C5FA8')['id']]));

    $size = array_values(sizes())[0];
    $this->putJson("/api/products/{$this->piece['id']}/sizes", ['size_ids' => [$size['id']]])->assertOk();
    $this->size = $size;
});

it('draws the facts on the server', function () {
    $this->get("/products/{$this->piece['id']}")->assertOk()
        ->assertSeeInOrder(['id="product-type"', 'Caixa', 'id="product-name"', 'Caixa Redonda'], false)
        ->assertSee('Madeira e Tecido · 1 tamanho · 2 conjuntos de cores · Preço sob consulta')
        ->assertSee('Com a filigrana na tampa.')
        ->assertSee("<a href=\"/products?type_id={$this->type['id']}&amp;all=1\">Caixa</a>", false)
        ->assertSee("<a href=\"/products?collection_id={$this->filigree['id']}\">Filigrana</a>", false);
});

it('draws the colour sets and sizes as radios, the first colour chosen', function () {
    $html = $this->get("/products/{$this->piece['id']}")->getContent();

    expect(substr_count($html, 'name="color-set"'))->toBe(2)
        ->and(substr_count($html, 'name="size"'))->toBe(1)
        ->and($html)->toMatch('/value="0"\s+checked/')
        ->and($html)->toContain('id="variant-chosen">· Branco e Dourado');
});

it('hands the script the piece it drew', function () {
    $html = $this->get("/products/{$this->piece['id']}")->getContent();
    preg_match('#<script type="application/json" id="product-data">(.*?)</script>#s', $html, $match);

    expect(json_decode($match[1], true))->toMatchArray(['id' => $this->piece['id'], 'name' => 'Caixa Redonda']);
});

it('keeps a closing tag in a name from ending the data early', function () {
    $piece = makeProduct('Caixa </script><b>x</b>');
    makeVariant($piece);

    $html = $this->get("/products/{$piece['id']}")->getContent();

    expect($html)->not->toContain('</script><b>x</b>');
});

describe('a link copied in a colour', function () {
    it('opens in that colour', function () {
        $blue = collect($this->getJson("/api/products/{$this->piece['id']}")->json('variants'))->last();

        $html = $this->get("/products/{$this->piece['id']}?cor={$blue['id']}")->getContent();

        expect($html)->toMatch('/value="1"\s+checked/')
            ->and($html)->toContain('id="variant-chosen">· Azul e Branco');
    });

    // Another piece's colour, or a stale one, is no reason to fail the page.
    it('opens in the first colour when the colour is not this piece\'s', function () {
        expect($this->get("/products/{$this->piece['id']}?cor=999999")->assertOk()->getContent())
            ->toContain('id="variant-chosen">· Branco e Dourado');
    });
});
