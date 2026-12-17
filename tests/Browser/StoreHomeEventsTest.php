<?php

use Illuminate\Support\Carbon;

/*
 * The landing page's events: one record, the tradition with the most editions
 * in its own card, six more cards and the rest behind a native disclosure.
 */

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-02 12:00', 'Europe/Lisbon'));

    romaria();
    foreach (range(1, 8) as $month) {
        makeEvent("Mostra de Artesanato de Arcos de Valdevez, edição de {$month}", sprintf('2025-%02d-01', $month), null,
            ['location' => 'Praça Municipal, Arcos de Valdevez']);
    }
});

function storeHomeEvents(int $width = 1440)
{
    return visit('/#events')->resize($width, 900);
}

const STORE_EVENT_CARDS_SHOWN = "[...document.querySelectorAll('#events .event-card')].filter((card) => card.checkVisibility()).length";

it('keeps the older events behind «Ver mais» until it is opened', function () {
    $page = storeHomeEvents();

    $page->assertSeeIn('#events .events-featured', '10')
        ->assertSeeIn('#events summary', 'Ver mais 2 eventos');
    expect($page->script(STORE_EVENT_CARDS_SHOWN))->toBe(6);

    $page->click('#events summary');

    expect($page->script(STORE_EVENT_CARDS_SHOWN))->toBe(8)
        ->and($page->script("document.querySelector('#events details').open"))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

it('fits a phone, closed and open', function (int $width) {
    $page = storeHomeEvents($width);
    $overflows = 'document.documentElement.scrollWidth > window.innerWidth';

    expect($page->script($overflows))->toBeFalse();
    $page->click('#events summary');
    expect($page->script($overflows))->toBeFalse();
})->with([320, 390]);
