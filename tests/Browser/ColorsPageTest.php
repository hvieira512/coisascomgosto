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
