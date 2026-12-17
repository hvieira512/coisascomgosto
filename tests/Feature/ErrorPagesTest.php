<?php

// A browser's error pages stay the shop's own; the API's stay JSON.

describe('error pages', function () {
    it('answers an unknown page with the custom 404, in the site chrome', function () {
        $this->get('/not-found')->assertNotFound()
            ->assertSee('Página não encontrada', false)
            ->assertSee('404', false)
            ->assertSee('Não encontrámos esta página.')
            ->assertSee('bootstrap/bootstrap.min.css', false)
            ->assertSee('Coisas com Gosto', false);
    });

    // The shell renders, as a 404; the page's JS shows the error state.
    it('renders the product page shell for an unknown product', function () {
        $this->get('/products/9999')->assertNotFound()->assertSee('id="detail-error"', false);
    });

    it('keeps an API 404 as JSON', function () {
        expect($this->get('/api/not-found')->assertNotFound()->headers->get('Content-Type'))->toStartWith('application/json');
    });

    it('keeps an API resource 404 as JSON', function () {
        expect($this->get('/api/products/9999')->assertNotFound()->headers->get('Content-Type'))->toStartWith('application/json');
    });
});
