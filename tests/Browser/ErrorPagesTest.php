<?php

// The shop's own 404, apart from StoreHomeTest, which builds pieces this page never shows.

it('answers a missing page with one white card and the two ways back', function () {
    $page = visit('/nao-existe');

    $page->assertSeeIn('.error-card', 'Erro 404')
        ->assertSeeIn('.error-card h1', 'Não encontrámos esta página.')
        ->assertAttribute('.error-card .btn-primary', 'href', '/products')
        ->assertAttribute('.error-card .btn-secondary', 'href', '/');
    expect($page->script("getComputedStyle(document.querySelector('.error-card')).backgroundColor"))->toBe('rgb(255, 255, 255)');
});
