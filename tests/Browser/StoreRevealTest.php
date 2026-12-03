<?php

/*
 * The landing page's sections below the screen rise in the first time they
 * are seen. Only the script hides them, only those below the screen at load,
 * and not at all for a visitor who asked for less motion.
 */

function storeRevealOpen(bool $still = false)
{
    $page = visit('/', array_filter([
        'viewport' => ['width' => 390, 'height' => 760],
        'reducedMotion' => $still ? 'reduce' : null,
    ]));
    waitUntil($page, "document.readyState === 'complete'");

    return $page;
}

it('draws every section shown, leaving the hiding to the script', function () {
    $this->get('/')->assertOk()
        ->assertDontSee('reveal-wait')
        ->assertDontSee('data-reveal');
});

it('holds back a section below the screen until it is scrolled to, then lets it go', function () {
    $page = storeRevealOpen();
    waitUntil($page, "document.getElementById('oficio').classList.contains('reveal-wait')");

    expect($page->script("[...document.querySelectorAll('#oficio [data-reveal]')].map(e => e.tagName)"))->toBe(['P', 'H2', 'LI', 'LI', 'LI'])
        ->and($page->script("getComputedStyle(document.querySelector('#oficio h2')).opacity"))->toBe('0');

    $page->script("scrollTo({ top: document.getElementById('oficio').offsetTop - 200, behavior: 'instant' })");
    waitUntil($page, "!document.querySelector('#oficio[class*=reveal], #oficio [data-reveal]')");

    expect($page->script("[...document.querySelectorAll('#oficio h2, #oficio li')].map(e => getComputedStyle(e).opacity)"))->toBe(array_fill(0, 4, '1'));
});

it('never holds back what is on the screen when the page opens', function () {
    $page = storeRevealOpen();
    waitUntil($page, "document.querySelector('.reveal-wait')");

    expect($page->script("[...document.querySelectorAll('.reveal-wait')].every(s => s.getBoundingClientRect().top >= innerHeight)"))->toBeTrue()
        ->and($page->script("document.querySelector('.hero [data-reveal], .hero.reveal-wait')"))->toBeNull();
});

it('holds nothing back for a visitor who asked for less motion', function () {
    $page = storeRevealOpen(still: true);
    $page->wait(0.3);

    expect($page->script("document.querySelectorAll('.reveal-wait, [data-reveal]').length"))->toBe(0);
});
