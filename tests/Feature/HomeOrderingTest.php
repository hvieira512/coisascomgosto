<?php

/*
 * The home page tells how an order goes after the craft, and answers the
 * usual questions last, just above the footer.
 */

use App\Models\Contact;

function homeOrderingPage(): string
{
    return test()->get('/')->assertOk()->getContent();
}

it('points the questions it cannot settle to the terms', function () {
    expect(homeOrderingPage())->toContain('href="/terms#warranty"')->not->toContain('#returns');
    $this->get('/terms')->assertSee('id="warranty"', false);
});

it('offers WhatsApp to a question it does not answer', function () {
    Contact::updateOrCreate(['id' => 1], ['whatsapp' => '939320334', 'email' => 'geral@example.com']);

    expect(homeOrderingPage())->toMatch('/<a class="btn btn-primary[^"]*" href="https:\/\/wa\.me\/939320334"/');
});

it('offers e-mail instead when the shop has no WhatsApp number', function () {
    Contact::updateOrCreate(['id' => 1], ['whatsapp' => null, 'email' => 'geral@example.com']);

    expect(homeOrderingPage())->toMatch('/<a class="btn btn-primary[^"]*" href="mailto:geral@example\.com"/');
});
