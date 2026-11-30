<?php

use App\Models\Event;
use Illuminate\Support\Carbon;

/*
 * The landing page's events: what is still to come as highlighted cards under
 * "Próximos eventos", what is over as a quiet list under "Onde já estivemos".
 */

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-08-15 12:00', 'Europe/Lisbon'));
});

function storeHomeEvents(int $width = 1440)
{
    return visit('/#events')->resize($width, 900);
}

it('draws upcoming events as cards with a navy date tile, the running one marked', function () {
    Event::create(['name' => 'Feira de Artesanato', 'starts_on' => '2026-08-07', 'ends_on' => '2026-08-23', 'location' => 'Viana do Castelo']);
    Event::create(['name' => 'Mercado de Natal', 'starts_on' => '2026-12-05']);

    $page = storeHomeEvents();

    $page->assertSeeIn('#events-upcoming h2', 'Próximos eventos')
        ->assertSeeIn('#events-upcoming .event-card >> nth=0', 'A decorrer')
        ->assertDontSeeIn('#events-upcoming .event-card >> nth=1', 'A decorrer')
        ->assertMissing('#events-past');
    expect($page->script("[...document.querySelectorAll('#events-upcoming .event-date')].map(e => [getComputedStyle(e).backgroundColor, getComputedStyle(e).color])"))
        ->toBe(array_fill(0, 2, ['rgb(31, 56, 100)', 'rgb(255, 255, 255)']));
    $page->assertNoJavaScriptErrors();
});

it('lists past events after the upcoming ones, as rows without a date tile', function () {
    Event::create(['name' => 'Mercado de Natal', 'starts_on' => '2026-12-05']);
    Event::create(['name' => 'Mostra de Inverno', 'starts_on' => '2026-01-10', 'location' => 'Ponte de Lima']);

    $page = storeHomeEvents();

    $page->assertSeeIn('#events-past h2', 'Onde já estivemos')
        ->assertSeeIn('#events-past .past-event', 'Mostra de Inverno')
        ->assertSeeIn('#events-past .past-event', '10 de Janeiro de 2026');
    expect($page->script("document.querySelector('#events-upcoming').compareDocumentPosition(document.querySelector('#events-past')) & Node.DOCUMENT_POSITION_FOLLOWING"))->toBeTruthy()
        ->and($page->script("document.querySelectorAll('#events-past .event-date').length"))->toBe(0);
});

it('fits a phone', function () {
    Event::create(['name' => 'Feira de Artesanato', 'starts_on' => '2026-08-07', 'ends_on' => '2026-08-23']);
    Event::create(['name' => 'Mostra de Inverno', 'starts_on' => '2026-01-10']);

    $page = storeHomeEvents(390);

    expect($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse();
});
