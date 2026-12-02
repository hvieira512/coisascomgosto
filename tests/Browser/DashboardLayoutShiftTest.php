<?php

/*
 * The dashboard draws its content from the API over server-rendered
 * placeholders. What sits above the page's main list or figures must already
 * have its final height, or everything under it jumps as a thumb is about to
 * tap. How many skeleton rows the list gets is another matter: that depends on
 * the data, so these tests only watch what comes before it.
 */

beforeEach(fn () => signIn(makeUser('shifts')));

/** Layout shifts that moved $selector, or anything holding it. */
function shiftsMoving($page, string $selector): array
{
    waitUntil($page, "!document.querySelector('.placeholder')");
    $page->wait(0.5);

    return $page->script(sprintf(<<<'JS'
        () => new Promise((resolve) => {
            const target = document.querySelector(%s);
            const moved = [];
            new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) for (const source of entry.sources) {
                    if (source.node?.nodeType === 1 && source.node.contains(target)
                        && source.previousRect.y !== source.currentRect.y) {
                        moved.push(`${source.node.tagName}#${source.node.id} ${source.previousRect.y}→${source.currentRect.y}`);
                    }
                }
            }).observe({ type: 'layout-shift', buffered: true });
            setTimeout(() => resolve(moved), 100);
        })
        JS, json_encode($selector)));
}

it('keeps the list where it was drawn while the count above it fills in', function (string $path, string $list) {
    makeCollection('Filigrana');
    makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']]);

    $page = visit($path, ['viewport' => ['width' => 390, 'height' => 844]]);

    expect(shiftsMoving($page, $list))->toBe([]);
})->with([
    ['/dashboard/colors', '#set-rows'],
    ['/dashboard/collections', '#collection-rows'],
]);

it('keeps the home figures where they were drawn', function () {
    $page = visit('/dashboard/home', ['viewport' => ['width' => 390, 'height' => 844]]);

    expect(shiftsMoving($page, '#totals'))->toBe([]);
});
