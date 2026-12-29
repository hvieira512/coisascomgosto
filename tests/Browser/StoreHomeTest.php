<?php

/*
 * The landing page: a stack of the newest pieces in the hero that deals itself
 * every few seconds, and a row of pieces drifting under it that still scrolls
 * by hand. Anything that moves stands still for a visitor who asked for less
 * motion.
 */

const HOME_PIECES = ['Caixa Redonda', 'Moldura Oval', 'Bastidor Bordado', 'Coração de Natal', 'Manel e Maria', 'Caixa de Joias', 'Bola de Natal'];

beforeEach(function () {
    signIn();

    $this->pieces = [];
    foreach (HOME_PIECES as $name) {
        $piece = makeProduct($name);
        $variant = makeVariant($piece);
        attachPhoto($piece['id'], $variant['id'], '/static/img/products/caixa-redonda-dourado.jpg');
        $this->pieces[] = $piece;
    }
});

function storeHomeOpen(int $width = 1440, bool $still = false)
{
    $page = visit('/', array_filter([
        'viewport' => ['width' => $width, 'height' => 900],
        'reducedMotion' => $still ? 'reduce' : null,
    ]));
    waitUntil($page, "document.querySelector('.showcase-card[data-slot=\"0\"] img').complete");

    return $page;
}

/** The index of the card at the front of the stack. */
function storeHomeFront($page): int
{
    return $page->script("[...document.querySelectorAll('.showcase-card')].findIndex(c => c.dataset.slot === '0')");
}

/**
 * From the next deal it schedules, the stack waits 200ms instead of
 * showcase.js's 5s, so a test can show in a second that nothing deals. A dot
 * for the card already in front reschedules without dealing.
 */
function storeHomeQuicken($page): void
{
    $page->script('(() => { const wait = window.setTimeout; window.setTimeout = (run, ms, ...rest) => wait(run, ms === 5000 ? 200 : ms, ...rest); })()');
    $page->script("document.querySelectorAll('.showcase-dot')[".storeHomeFront($page).'].click()');
}

/** [front card, the pill's piece, the current dot], read at one instant. */
function storeHomeShowing($page): array
{
    return $page->script(<<<'JS'
        [
            [...document.querySelectorAll('.showcase-card')].findIndex(c => c.dataset.slot === '0'),
            document.querySelector('.showcase-pill:not([hidden])').textContent.split('·')[0].trim(),
            [...document.querySelectorAll('.showcase-dot')].findIndex(d => d.getAttribute('aria-current') === 'true'),
        ]
        JS);
}

it('leads with the newest piece, its photograph fetched first', function () {
    $page = storeHomeOpen();
    $newest = end($this->pieces);

    $page->assertAttribute('.showcase-card[data-slot="0"]', 'href', "/products/{$newest['id']}")
        ->assertAttribute('.showcase-card[data-slot="0"] img', 'fetchpriority', 'high');
    expect(storeHomeShowing($page))->toBe([0, 'Bola de Natal', 0]);
    expect($page->script("[...document.querySelectorAll('.showcase-card:not([data-slot=\"0\"]) img')].map(i => i.loading)"))
        ->toBe(array_fill(0, 4, 'lazy'))
        ->and($page->script("[...document.querySelectorAll('.showcase-card[aria-hidden=\"true\"]')].length"))->toBe(4);
    $page->assertNoJavaScriptErrors();
});

it('deals the next piece every few seconds, the pill and dots following', function () {
    $page = storeHomeOpen();

    waitUntil($page, "[...document.querySelectorAll('.showcase-card')].findIndex(c => c.dataset.slot === '0') === 1");

    // Read in one go: the stack goes on dealing while the test talks to the page.
    expect(storeHomeShowing($page))->toBe([1, 'Caixa de Joias', 1]);
    $page->assertNoJavaScriptErrors();
});

it('stays on its piece once paused', function () {
    $page = storeHomeOpen();
    storeHomeQuicken($page);
    // Dealing quickly now, so a pause that did nothing would show within the second.
    waitUntil($page, "[...document.querySelectorAll('.showcase-card')].findIndex(c => c.dataset.slot === '0') > 0");

    $page->script("document.querySelector('.showcase-pause').click()");
    $page->assertAttribute('.showcase-pause', 'aria-pressed', 'true');
    $paused = storeHomeFront($page);
    $page->wait(1);

    expect(storeHomeFront($page))->toBe($paused);
});

it('brings a piece to the front from its dot', function () {
    $page = storeHomeOpen();

    $page->script("document.querySelector('.showcase-pause').click()");
    $page->script("document.querySelectorAll('.showcase-dot')[3].click()");

    expect(storeHomeShowing($page))->toBe([3, 'Coração de Natal', 3])
        ->and($page->script("document.querySelectorAll('.showcase-card')[3].hasAttribute('aria-hidden')"))->toBeFalse();
});

it('keeps the stack and the row still for a visitor who asked for less motion', function () {
    $page = storeHomeOpen(still: true);
    storeHomeQuicken($page);
    $page->wait(1);

    expect(storeHomeFront($page))->toBe(0)
        ->and($page->script("document.querySelector('.showcase-pause').hidden"))->toBeTrue()
        ->and($page->script("document.querySelector('.showcase').classList.contains('is-live')"))->toBeTrue()
        // A plain scrolling row: no copies to drift through.
        ->and($page->script("document.querySelectorAll('.piece-row-item').length"))->toBe(7)
        ->and($page->script("document.querySelector('[data-piece-row]').scrollLeft"))->toBe(0)
        ->and($page->script("document.querySelector('.piece-row-pause').hidden"))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

it('drifts the row of pieces once it is in view, and stops it under the pointer', function () {
    $page = storeHomeOpen();
    $row = "document.querySelector('[data-piece-row]')";

    // At rest it sits one set of copies along: seven cards of 246px. Out of view
    // it stays there past the 2.5s a row in view rests before drifting.
    waitUntil($page, "performance.now() > performance.getEntriesByType('navigation')[0].domContentLoadedEventEnd + 2600");
    expect($page->script("{$row}.scrollLeft"))->toBe(1722);

    // Not to the top: Chromium on Linux keeps its unseen mouse at 0,0, and a row
    // scrolled under it is hovered, which rightly holds the drift.
    $page->script("{$row}.scrollIntoView({block: 'center'})");
    // It rests a moment, lined up, before it drifts.
    expect($page->script("{$row}.scrollLeft"))->toBe(1722);
    // Far enough along that the nearest card edge is not where it stops.
    waitUntil($page, "{$row}.scrollLeft > 1722 + 60");
    // Captured ahead of the row's own listener: where it was the moment the pointer arrived.
    $page->script("addEventListener('pointerenter', (e) => { if (e.target === {$row}) window.arrivedAt = e.target.scrollLeft; }, true)");
    $page->hover('[data-piece-row]');
    $page->wait(0.5);

    expect(abs($page->script("{$row}.scrollLeft") - $page->script('window.arrivedAt')))->toBeLessThanOrEqual(1);

    // And it carries on from there once the pointer leaves.
    $held = $page->script("{$row}.scrollLeft");
    $page->hover('#h-pecas');
    waitUntil($page, "{$row}.scrollLeft > {$held}");
    expect($page->script("{$row}.scrollLeft"))->toBeLessThan($held + 40);
});

it('drags the row with the mouse without opening the card it was grabbed by', function () {
    $page = storeHomeOpen();
    $row = "document.querySelector('[data-piece-row]')";
    $page->script("document.querySelector('.piece-row-pause').click()");

    // From the third piece's middle to the first's, past the seven copies ahead of
    // them: two cards and their gaps on from 1722, which wraps round to 492.
    $page->drag('.piece-row-item:nth-child(10) .piece-card', '.piece-row-item:nth-child(8) .piece-card');
    waitUntil($page, "Math.abs({$row}.scrollLeft - 492) <= 2");

    expect(abs($page->script("{$row}.scrollLeft") - 492))->toBeLessThanOrEqual(2);
    $page->assertPathIs('/');

    // Dragged back past the start of the copies, it wraps round as the drift does.
    $page->drag('.piece-row-item:nth-child(3) .piece-card', '.piece-row-item:nth-child(6) .piece-card');
    // 492 - 738 wraps to 1722 - 246.
    waitUntil($page, "Math.abs({$row}.scrollLeft - 1476) <= 2");
    expect(abs($page->script("{$row}.scrollLeft") - 1476))->toBeLessThanOrEqual(2);
    $page->assertPathIs('/')->assertNoJavaScriptErrors();
});

it('opens the piece from a plain click on its card in the row', function () {
    $page = storeHomeOpen();
    $href = $page->script("document.querySelector('.piece-row-item:nth-child(9) .piece-card').getAttribute('href')");

    $page->click('.piece-row-item:nth-child(9) .piece-card');

    $page->assertPathIs($href);
});

// Paused, so the drift cannot move it before it is measured.
it('starts the row with its first piece lined up under the heading', function () {
    $page = storeHomeOpen(1280);
    $page->script("document.querySelector('.piece-row-pause').click()");
    $page->script("document.querySelector('#h-pecas').scrollIntoView()");

    $left = fn (string $selector) => $page->script("document.querySelector('{$selector}').getBoundingClientRect().left");
    expect(abs($left('.piece-row-item:not([aria-hidden])') - $left('#h-pecas')))->toBeLessThanOrEqual(1);
});

it('repeats the row for the drift without announcing the copies', function () {
    $page = storeHomeOpen();

    // A set ahead of the seven pieces and one behind, enough to cover 1440px.
    expect($page->script("document.querySelectorAll('.piece-row-item').length"))->toBe(21)
        ->and($page->script("[...document.querySelectorAll('.piece-row-item[aria-hidden=\"true\"] a')].every(a => a.tabIndex === -1)"))->toBeTrue()
        ->and($page->script("document.querySelectorAll('.piece-row-item:not([aria-hidden]) a').length"))->toBe(7);
});
