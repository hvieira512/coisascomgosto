<?php

/*
 * The dashboard draws its content from the API over server-rendered
 * placeholders. Whatever decides the page's height above the fold must come
 * with the page (home's Por fazer strip, a list's number of rows, a count line's
 * height), or everything under it jumps as a thumb is about to tap.
 */

beforeEach(fn () => signIn(makeUser('shifts')));

function waitForDashboard($page)
{
    waitUntil($page, "!document.querySelector('.placeholder')");
    $page->wait(0.5);

    return $page;
}

/** Layout shifts that moved $selector, or anything holding it. */
function shiftsMoving($page, string $selector): array
{
    return waitForDashboard($page)->script(sprintf(<<<'JS'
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

// The whole page, with a piece lacking a photograph (so home has its Por fazer
// strip) and one row per list where the skeleton used to draw five or six.
it('stays under Google\'s "good" layout shift on a phone', function (string $path) {
    $set = makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']]);
    makeCollection('Filigrana');
    makeVariant(makeProduct('Caixa Redonda'), $set);

    $page = waitForDashboard(visit($path, ['viewport' => ['width' => 390, 'height' => 844]]));
    $shift = $page->script(<<<'JS'
        () => new Promise((resolve) => {
            let total = 0;
            new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) if (!entry.hadRecentInput) total += entry.value;
            }).observe({ type: 'layout-shift', buffered: true });
            setTimeout(() => resolve(total), 100);
        })
        JS);

    expect($shift)->toBeLessThan(0.1);
})->with(['/dashboard/home', '/dashboard/colors', '/dashboard/collections', '/dashboard/types']);
