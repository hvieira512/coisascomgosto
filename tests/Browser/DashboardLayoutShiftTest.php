<?php

/*
 * The dashboard draws its content from the API over server-rendered
 * placeholders. Whatever decides the page's height above the fold must come
 * with the page (home's Por fazer strip, a list's number of rows, a count line's
 * height), or everything under it jumps as a thumb is about to tap.
 */

beforeEach(fn () => signIn(makeUser('shifts')));

// The whole page, with a piece lacking a photograph (so home has its Por fazer
// strip) and one row per list where the skeleton used to draw five or six.
it('stays under Google\'s "good" layout shift on a phone', function (string $path) {
    $set = makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']]);
    makeCollection('Filigrana');
    makeVariant(makeProduct('Caixa Redonda'), $set);

    $page = visit($path, ['viewport' => ['width' => 390, 'height' => 844]]);
    waitUntil($page, "!document.querySelector('.placeholder')");
    $page->wait(0.5);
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
})->with(['/dashboard/home', '/dashboard/colors']);
