<?php

/*
 * Filtering the catalogue without a mouse. The entries were once <a>s with no
 * href, then role="checkbox" stand-ins; now they are real checkboxes inside
 * chips, so the keyboard and the screen reader get them for free. They add up,
 * so checkboxes, not radios or toggle buttons.
 */

beforeEach(fn () => signIn());

/** The grid is refetched when a filter changes, so counting straight after a keypress counts the old grid. */
function keyboardWaitForCards($page, int $count): void
{
    waitUntil($page, "document.querySelectorAll('#product-grid .product-card').length === {$count}");
}

function keyboardBox(string $name): string
{
    return ".filter-entry:has-text(\"{$name}\") input >> nth=0";
}

function keyboardChecked($page, string $name): bool
{
    return $page->script("[...document.querySelectorAll('.filter-entry')].find(e => e.textContent.includes('{$name}')).querySelector('input').checked");
}

/** Two types with pieces and no collections, so the page opens on the pieces. */
function keyboardCatalogue()
{
    $box = makeProductType('Caixa');
    $frame = makeProductType('Moldura');
    makeProduct('Caixa Redonda', typeId: $box['id']);
    makeProduct('Caixa de Joias', typeId: $box['id']);
    makeProduct('Moldura Oval', typeId: $frame['id']);

    $page = visit('/products')->resize(1280, 900);
    waitUntil($page, "document.querySelector('.filter-entry input') !== null");

    return $page;
}

/** Real key presses rather than .focus(): only keyboard interaction makes :focus-visible match. */
function keyboardFocusByTab($page, int $limit = 40): void
{
    $page->keys('#filter-search', 'Tab');
    for ($i = 0; $i < $limit; $i++) {
        if ($page->script("document.activeElement?.matches('.filter-entry input')")) {
            return;
        }
        $page->keys(':focus', 'Tab');
    }
    test()->fail("{$limit} tabs from the search box and no filter was reached");
}

describe('the entries are checkboxes', function () {
    it('makes every entry a real checkbox, live when it has pieces', function () {
        $page = keyboardCatalogue();

        expect($page->script("[...document.querySelectorAll('.filter-entry input')].map(i => i.type + ':' + i.disabled)"))
            ->not->toBeEmpty()
            ->each->toBe('checkbox:false');
    });

    // Listed, as part of the workshop's vocabulary, but ticking it could only empty the grid.
    it('disables an entry with nothing behind it', function () {
        makeProductType('Tipo vazio');
        makeProduct('Uma peça');

        $page = visit('/products');
        waitUntil($page, "document.querySelector('.filter-entry input') !== null");

        expect($page->script("[...document.querySelectorAll('.filter-entry')].find(e => e.textContent.includes('Tipo vazio')).querySelector('input').disabled"))->toBeTrue();
    });

    it('is reached by pressing Tab', function () {
        $page = keyboardCatalogue();

        keyboardFocusByTab($page);

        expect($page->script('document.activeElement.type'))->toBe('checkbox');
    });

    it('names each box by its label', function () {
        $page = keyboardCatalogue();

        expect($page->script("[...document.querySelectorAll('.filter-entry input')].every(i => i.labels.length === 1 && i.labels[0].textContent.trim() !== '')"))->toBeTrue();
    });
});

describe('the keyboard does what the mouse does', function () {
    it('ticks the focused entry with Space', function () {
        $page = keyboardCatalogue();
        keyboardWaitForCards($page, 3);

        $page->keys(keyboardBox('Caixa'), 'Space');
        keyboardWaitForCards($page, 2);

        expect(keyboardChecked($page, 'Caixa'))->toBeTrue();
        $page->assertNoJavaScriptErrors();
    });

    it('unticks it with Space again', function () {
        $page = keyboardCatalogue();
        $page->keys(keyboardBox('Caixa'), 'Space');
        keyboardWaitForCards($page, 2);

        $page->keys(':focus', 'Space');
        keyboardWaitForCards($page, 3);

        expect(keyboardChecked($page, 'Caixa'))->toBeFalse();
    });

    it('does not scroll the page on Space', function () {
        $page = keyboardCatalogue();

        $page->keys(keyboardBox('Caixa'), 'Space');
        keyboardWaitForCards($page, 2);

        expect($page->script('window.scrollY'))->toBe(0);
    });

    it('lets two be ticked at once', function () {
        $page = keyboardCatalogue();

        $page->keys(keyboardBox('Caixa'), 'Space');
        keyboardWaitForCards($page, 2);
        $page->keys(keyboardBox('Moldura'), 'Space');
        keyboardWaitForCards($page, 3);

        expect(keyboardChecked($page, 'Caixa'))->toBeTrue()
            ->and(keyboardChecked($page, 'Moldura'))->toBeTrue();
    });

    // The box itself is small; the ring goes round the whole chip.
    it('shows a focused entry visibly focused', function () {
        $page = keyboardCatalogue();

        keyboardFocusByTab($page);

        expect($page->script("getComputedStyle(document.activeElement.closest('.filter-entry')).outlineStyle"))->toBe('solid');
    });
});
