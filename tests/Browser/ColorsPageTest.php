<?php

use App\Models\Collection;

/*
 * The dashboard's Cores page: its filter bar narrows the colour sets in the
 * browser, since every set is already loaded.
 */

beforeEach(fn () => signIn());

function colorsPageSets($page): array
{
    return $page->script("() => [...document.querySelectorAll('#set-rows > [data-set-id] .color-set-name')].map(n => n.textContent)");
}

it('keeps a new set\'s colours in the order they were ticked', function () {
    $gold = makeColor('Dourado', '#C9A227');
    $white = makeColor('Branco', '#FFFFFF');
    $filigrana = makeCollection('Filigrana');

    $page = visit('/dashboard/colors')->resize(1280, 900);
    waitUntil($page, "!document.querySelector('#set-rows .placeholder')");
    $page->click('#new-set');
    // The chips fill in after the dialog opens, and on a slow runner the click came first.
    waitUntil($page, "visible('#formModal #sf-colors')"
        ." && document.querySelectorAll('#sf-colors .choice-chip').length === 2"
        ." && document.querySelectorAll('#sf-collections .choice-chip').length === 1");
    $page->fill('#sf-name', 'Branco e Dourado');
    $page->click('#sf-colors .choice-chip:has-text("Branco")');
    $page->click('#sf-colors .choice-chip:has-text("Dourado")');
    $page->click('#sf-collections .choice-chip:has-text("Filigrana")');
    $page->click('#formModal [data-dialog-submit]');
    waitUntil($page, "!visible('#formModal')");

    $set = $this->getJson('/api/color-sets/')->json('color_sets.0');
    expect(array_column($set['colors'], 'id'))->toBe([$white['id'], $gold['id']])
        ->and(array_column($set['collections'], 'id'))->toBe([$filigrana['id']]);
});

describe('the set filters', function () {
    beforeEach(function () {
        $white = makeColor('Branco', '#FFFFFF');
        $filigrana = makeCollection('Filigrana');
        makeColorSet('Branco e Dourado', [$white['id']], [$filigrana['id']]);
        makeColorSet('Preto e Branco', [$white['id']]);

        $this->page = visit('/dashboard/colors')->resize(1280, 900);
        waitUntil($this->page, "document.querySelectorAll('#set-rows > [data-set-id]').length === 2");
    });

    it('narrow the sets by name', function () {
        $this->page->fill('#set-filter-q', 'preto');
        waitUntil($this->page, "document.querySelectorAll('#set-rows > [data-set-id]').length === 1");

        expect(colorsPageSets($this->page))->toBe(['Preto e Branco']);
        $this->page->assertVisible('#set-filter-clear');
    });

    it('narrow the sets by collection, and clear', function () {
        waitUntil($this->page, "document.querySelectorAll('#set-filter-collection option').length === 2");
        $this->page->select('#set-filter-collection', (string) Collection::first()->id);
        waitUntil($this->page, "document.querySelectorAll('#set-rows > [data-set-id]').length === 1");
        expect(colorsPageSets($this->page))->toBe(['Branco e Dourado']);

        $this->page->click('#set-filter-clear');
        waitUntil($this->page, "document.querySelectorAll('#set-rows > [data-set-id]').length === 2");
        expect($this->page->value('#set-filter-collection'))->toBe('');
        $this->page->assertNoJavaScriptErrors();
    });
});
