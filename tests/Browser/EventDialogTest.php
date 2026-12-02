<?php

/*
 * The events page: creating steps through two groups and writes only at the
 * end; editing is one form, and saves the event it opened rather than the
 * create form that stays in the DOM beside it.
 */

beforeEach(fn () => signIn());

function eventDialogVisible(string $selector): string
{
    return "!!document.querySelector('{$selector}')?.checkVisibility({ visibilityProperty: true })";
}

function eventDialogTotal(): int
{
    return test()->getJson('/api/events/')->json('pagination.total');
}

it('steps through creating and writes only on the last step', function () {
    $page = visit('/dashboard/events')->resize(1280, 900);
    waitUntil($page, eventDialogVisible('#new-event'));

    $page->click('#new-event');
    waitUntil($page, "document.querySelector('#newEventModal [data-step-label]')?.textContent.includes('Passo 1 de 2')");
    expect($page->script('() => '.eventDialogVisible('#newEventModal [data-step-back]')))->toBeFalse();

    $page->fill('#newEventModal [name="name"]', 'Feira do Livro');
    $page->fill('#newEventModal [name="starts_on"]', '2027-05-01');
    $page->click('#newEventModal [data-step-next]');
    waitUntil($page, "document.querySelector('#newEventModal [data-step-label]').textContent.includes('Passo 2 de 2')");
    expect(eventDialogTotal())->toBe(0);

    $page->click('#newEventModal [data-step-next]');
    waitUntil($page, '!'.eventDialogVisible('#newEventModal'));
    expect($this->getJson('/api/events/')->json('events.*.name'))->toBe(['Feira do Livro']);
});

it('edits in one form and saves the event it opened', function () {
    created('/api/events/', ['name' => 'Mercado de Natal', 'starts_on' => '2027-12-01']);

    $page = visit('/dashboard/events')->resize(1280, 900);
    // Open and close the create dialog first, so its form sits in the DOM too.
    waitUntil($page, eventDialogVisible('#new-event'));
    $page->click('#new-event');
    waitUntil($page, "document.getElementById('newEventModal').contains(document.activeElement)");
    $page->keys(':focus', 'Escape');
    waitUntil($page, '!'.eventDialogVisible('#newEventModal'));

    $page->click('#event-rows li[data-event-id] .dash-row-name');
    waitUntil($page, eventDialogVisible('#editEventModal [name="name"]'));
    $page->assertCount('#editEventModal [data-step-label]', 0);

    $page->fill('#editEventModal [name="name"]', 'Mercado de Natal de Braga');
    $page->fill('#editEventModal [name="location"]', 'Braga');
    $page->click('#editEventModal [data-dialog-submit]');
    waitUntil($page, '!'.eventDialogVisible('#editEventModal'));

    expect($this->getJson('/api/events/')->json('events.*.name'))->toBe(['Mercado de Natal de Braga']);
});

// "Na loja" was the old home-page row, a big "7–23" that wrapped; it is now the shop's own card.
describe('the preview of the shop', function () {
    it('draws the newest event as a card of «Por onde andamos»', function () {
        foreach ([['XXIV Feira do Artesanato', '2024-07-05'], ['XXV Feira do Artesanato', '2025-07-04'], ['Mercado de Natal', '2023-12-01']] as [$name, $on]) {
            $this->postJson('/api/events/', ['name' => $name, 'starts_on' => $on, 'location' => 'Jardim Público, Viana do Castelo'])->assertCreated();
        }

        $page = visit('/dashboard/events')->resize(1280, 900);
        waitUntil($page, "document.querySelector('#event-store-preview .event-card') !== null");

        $page->assertSeeIn('#event-store-preview .event-name', 'Feira do Artesanato')
            ->assertSeeIn('#event-store-preview .event-place', 'Viana do Castelo')
            ->assertSeeIn('#event-store-preview .event-times', '2 vezes')
            ->assertCount('#event-store-preview .event-year', 2)
            ->assertNoJavaScriptErrors();
        // The shop's look, not the dashboard's: the card is the theme's, rounded and padded as on the home page.
        expect($page->script("getComputedStyle(document.querySelector('#event-store-preview .event-card')).borderRadius"))->toBe('20px');
    });

    it('stays away while there is nothing to preview', function () {
        $page = visit('/dashboard/events')->resize(1280, 900);
        waitUntil($page, "document.querySelector('#event-rows .dash-rows') !== null && !document.querySelector('#event-rows .placeholder')");

        $page->assertMissing('#event-store');
    });
});
