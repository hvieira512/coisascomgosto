<?php

/*
 * What a link to a page carries: the line under a search result and the card
 * a chat or a social feed draws for it.
 */

it('describes the home page with the shop line and the lid', function () {
    $this->get('/')->assertOk()
        ->assertSee('<meta name="description" content="Artesanato com alma minhota: artefactos em madeira decorados com motivos', false)
        ->assertSee('<title>Coisas com Gosto · Artesanato minhoto em madeira</title>', false)
        ->assertSee('<meta property="og:title" content="Coisas com Gosto · Artesanato minhoto em madeira">', false)
        ->assertSee('<meta property="og:description" content="Artesanato com alma minhota: artefactos em madeira decorados com motivos', false)
        ->assertSee('<meta property="og:image" content="http://localhost/static/img/hero-lid.jpg">', false)
        ->assertSee('<meta property="og:type" content="website">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee('<meta name="theme-color" content="#F5F7FA">', false);
});

it('describes the catalogue in its own words', function () {
    $this->get('/products')->assertOk()
        ->assertSee('<meta name="description" content="Peças feitas à mão, por encomenda.', false)
        ->assertSee('<meta property="og:title" content="Peças · Coisas com Gosto">', false)
        ->assertSee('<meta property="og:image" content="http://localhost/static/img/hero-lid.jpg">', false);
});

it('describes a piece by its name, its description and its first photograph', function () {
    signIn();
    $product = makeProduct('Caixa Redonda', 'Caixa redonda com a filigrana na tampa.');
    $variant = makeVariant($product);
    $image = $this->post("/api/products/{$product['id']}/images/upload", ['variant_id' => $variant['id'], 'file' => photo()], ['Accept' => 'application/json'])
        ->assertCreated()->json();

    $this->get("/products/{$product['id']}")->assertOk()
        ->assertSee('<title>Caixa Redonda · Coisas com Gosto</title>', false)
        ->assertSee('<meta property="og:title" content="Caixa Redonda · Coisas com Gosto">', false)
        ->assertSee('<meta name="description" content="Caixa redonda com a filigrana na tampa.">', false)
        ->assertSee('<meta property="og:image" content="http://localhost'.$image['url'].'">', false);
});

// A shared link may carry a colour or a filter; the page it names is the one without.
it('names its own address, without the query, as canonical and for link previews', function () {
    signIn();
    $product = makeProduct('Caixa Redonda');

    $this->get("/products/{$product['id']}?cor=3")->assertOk()
        ->assertSee("<link rel=\"canonical\" href=\"http://localhost/products/{$product['id']}\">", false)
        ->assertSee("<meta property=\"og:url\" content=\"http://localhost/products/{$product['id']}\">", false);
});

it('falls back to the shop line and the lid for a piece without either', function () {
    signIn();
    $product = makeProduct('Caixa Muda', '');

    $this->get("/products/{$product['id']}")->assertOk()
        ->assertSee('<meta name="description" content="Artesanato com alma minhota: artefactos em madeira decorados com motivos', false)
        ->assertSee('<meta property="og:image" content="http://localhost/static/img/hero-lid.jpg">', false);
});

// The shell renders, as a 404; the page's JS shows the error state.
it('keeps the page for a piece that does not exist, answered as not found', function () {
    $html = $this->get('/products/9999')->assertNotFound()
        ->assertSee('<title>Peça · Coisas com Gosto</title>', false)
        ->assertSee('id="detail-error"', false)
        ->assertSee('Esta peça já não está no catálogo.')
        ->getContent();

    expect($html)->not->toContain('application/ld+json');
});

it('escapes a piece\'s name in the title once, not twice', function () {
    signIn();
    $product = makeProduct('Linhas & Laços');

    $this->get("/products/{$product['id']}")->assertOk()
        ->assertSee('<title>Linhas &amp; Laços · Coisas com Gosto</title>', false);
});
