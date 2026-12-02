<?php

/*
 * Moving between dashboard pages is a full page load, dressed as a change of
 * content: a cross-document view transition keeps the rail and the tab bar in
 * place, and speculation rules build the next page while the pointer rests on
 * its link. Browsers without either simply navigate.
 */

beforeEach(fn () => signIn(makeUser('nav')));

/** Follow $link from /dashboard/home and say whether the old page handed over to a view transition. */
function dashboardNavigate(string $link, int $width, string $motion = 'no-preference'): array
{
    $page = visit('/dashboard/home', ['viewport' => ['width' => $width, 'height' => 900], 'reducedMotion' => $motion]);
    $chrome = $width >= 992 ? '.dash-rail' : '.dash-tabbar';
    $box = "JSON.stringify(document.querySelector('{$chrome}').getBoundingClientRect())";

    $before = $page->script("() => { window.addEventListener('pageswap', (event) => sessionStorage.setItem('vt', String(Boolean(event.viewTransition)))); return {$box}; }");
    $page->click("{$chrome} a[href=\"{$link}\"]");
    waitUntil($page, "location.pathname === '{$link}' && document.readyState === 'complete'");

    return [
        'transition' => $page->script("() => sessionStorage.getItem('vt')"),
        'moved' => $page->script("() => {$box}") !== $before,
        'errors' => $page->page()->javaScriptErrors(),
    ];
}

it('keeps the rail in place and crossfades the rest', function () {
    expect(dashboardNavigate('/dashboard/colors', 1280))
        ->toBe(['transition' => 'true', 'moved' => false, 'errors' => []]);
});

it('keeps the tab bar in place on a phone', function () {
    expect(dashboardNavigate('/dashboard/colors', 390))
        ->toBe(['transition' => 'true', 'moved' => false, 'errors' => []]);
});

it('just navigates when motion is reduced', function () {
    expect(dashboardNavigate('/dashboard/colors', 1280, 'reduce')['transition'])->toBe('false');
});

it('prerenders only dashboard links, and never the one to sign out', function () {
    $page = visit('/dashboard/home');

    $rules = $page->script("() => JSON.parse(document.querySelector('script[type=speculationrules]').textContent)");
    expect($rules)->toBe(['prerender' => [[
        'where' => ['and' => [['href_matches' => '/dashboard/*'], ['not' => ['selector_matches' => '[aria-current=page]']]]],
        'eagerness' => 'moderate',
    ]]])
        // Sair is a POST form, which no speculation rule follows.
        ->and($page->script("() => [...document.querySelectorAll('a')].filter((a) => /logout/.test(a.href)).length"))->toBe(0)
        ->and($page->script("() => document.querySelector('form[action=\"/logout\"]').method"))->toBe('post');
});

// Prerendering cannot be driven headlessly (Chromium turns it off while DevTools
// is attached), so this fakes the state core/api.js reads.
it('asks for a prerendered page\'s data only once it is shown', function () {
    $page = visit('/dashboard/home');

    $calls = $page->script(<<<'JS'
        async () => {
            Object.defineProperty(document, 'prerendering', { configurable: true, get: () => true });
            const calls = [];
            window.fetch = async (url) => { calls.push(String(url)); return new Response('{}', { status: 200 }); };
            const api = await import('/static/js/core/api.js?prerendered');
            const answered = api.request('/api/colors/');
            await new Promise((resolve) => setTimeout(resolve, 100));
            const before = calls.length;
            Object.defineProperty(document, 'prerendering', { configurable: true, get: () => false });
            document.dispatchEvent(new Event('prerenderingchange'));
            await answered;
            return [before, calls.length];
        }
        JS);

    expect($calls)->toBe([0, 1]);
});
