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

it('places the timeline after the craft and the questions last before the footer', function () {
    $html = homeOrderingPage();
    $at = fn (string $id) => strpos($html, "id=\"{$id}\"");

    expect($at('oficio'))->toBeLessThan($at('como-trabalhamos'))
        ->and($at('como-trabalhamos'))->toBeLessThan($at('perguntas'))
        ->and($at('perguntas'))->toBeLessThan($at('contacts'));
});

it('walks an order through five steps, deposit and reply time included', function () {
    $html = homeOrderingPage();

    expect(substr_count($html, 'class="how-step"'))->toBe(5)
        ->and($html)->toContain('Em um ou dois dias, com o preço e o prazo.')
        ->toContain('Nas peças por encomenda, um sinal antes de começar.')
        ->toContain('3 anos de garantia em todas as peças');
});

it('asks eight questions, starting at the price, since the timeline already says how to order', function () {
    preg_match_all('/<details class="faq-item" name="faq">\s*<summary>\s*<span>([^<]+)<\/span>/', homeOrderingPage(), $questions);

    expect($questions[1])->toHaveCount(8)
        ->and($questions[1][0])->toBe('Porque é que o preço é sob consulta?')
        ->and($questions[1])->not->toContain('Como faço uma encomenda?');
});

it('points the questions it cannot settle to the terms', function () {
    expect(homeOrderingPage())->toContain('href="/terms#returns"')->toContain('href="/terms#warranty"');
    $this->get('/terms')->assertSee('id="returns"', false)->assertSee('id="warranty"', false);
});

it('offers WhatsApp to a question it does not answer', function () {
    Contact::updateOrCreate(['id' => 1], ['whatsapp' => '939320334', 'email' => 'geral@example.com']);

    expect(homeOrderingPage())->toMatch('/<a class="btn btn-primary[^"]*" href="https:\/\/wa\.me\/939320334"/');
});

it('offers e-mail instead when the shop has no WhatsApp number', function () {
    Contact::updateOrCreate(['id' => 1], ['whatsapp' => null, 'email' => 'geral@example.com']);

    expect(homeOrderingPage())->toMatch('/<a class="btn btn-primary[^"]*" href="mailto:geral@example\.com"/');
});
