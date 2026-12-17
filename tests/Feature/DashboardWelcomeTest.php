<?php

/*
 * The dashboard's home receives whoever makes the pieces: a greeting by the
 * hour, the week's enquiries first, and a calm word when nothing is missing.
 */

use App\Models\ColorSet;
use App\Models\ProductVariant;
use Illuminate\Support\Carbon;

beforeEach(function () {
    signIn();
});

it('greets by the time of day, with the date in words', function (string $time, string $greeting) {
    $this->travelTo(Carbon::parse("2026-12-01 {$time}", 'Europe/Lisbon'));

    $this->get('/dashboard/home')->assertOk()
        ->assertSee("<h1 class=\"store-heading\">{$greeting}</h1>", false)
        ->assertSee('Terça-feira, 1 de dezembro');
})->with([
    'morning' => ['09:30', 'Bom dia'],
    'afternoon' => ['15:00', 'Boa tarde'],
    'night' => ['22:15', 'Boa noite'],
    'small hours' => ['03:00', 'Boa noite'],
]);

it('leads with the week\'s enquiries and the piece asked about most', function () {
    $box = pieceWithVariant('Caixa Redonda', 'Branco e Dourado');
    $heart = pieceWithVariant('Coração', 'Vermelho');
    foreach ([0, 1, 2] as $daysAgo) {
        recordEvent('enquiry', $daysAgo, ['product_id' => $box['product']['id'], 'variant_id' => $box['variant']['id']]);
    }
    recordEvent('enquiry', 1, ['product_id' => $heart['product']['id']]);
    recordEvent('enquiry', 9, ['product_id' => $heart['product']['id']]);

    $this->get('/dashboard/home')->assertOk()
        ->assertSee('4 pedidos de informação esta semana')
        ->assertSee('A peça por que mais perguntam: Caixa Redonda, em Branco e Dourado.');
});

it('says nothing about enquiries in a week without one', function () {
    recordEvent('enquiry', 9, ['product_id' => pieceWithVariant()['product']['id']]);

    $this->get('/dashboard/home')->assertOk()->assertDontSee('pedido de informação esta semana')
        ->assertDontSee('id="asked-week"', false);
});

it('says all is in order when no piece lacks a photograph and no collection a cover', function () {
    $this->get('/dashboard/home')->assertOk()
        ->assertSee('Tudo em dia')
        ->assertDontSee('id="todo"', false);
});

it('drops the calm word when something is missing', function () {
    makeProduct('Caixa sem fotografia');

    $this->get('/dashboard/home')->assertOk()
        ->assertSee('id="todo"', false)
        ->assertDontSee('Tudo em dia');
});

it('names the one piece without a photograph, and counts several', function () {
    makeProduct('Caixa Redonda');
    $this->get('/dashboard/home')->assertSee('Caixa Redonda ainda não tem fotografia');

    makeProduct('Moldura');
    $this->get('/dashboard/home')->assertSee('2 peças ainda não têm fotografia');
});

it('names the piece asked about most in all its colours, then its colour asked most', function () {
    $box = pieceWithVariant('Caixa Redonda', 'Branco e Dourado');
    $blue = ProductVariant::create(['product_id' => $box['product']['id'], 'color_set_id' => ColorSet::create(['name' => 'Azul e Branco'])->id]);
    $heart = pieceWithVariant('Coração', 'Vermelho');
    foreach ([[$box['variant']['id'], 3], [$blue->id, 2]] as [$variant, $times]) {
        foreach (range(1, $times) as $_) {
            recordEvent('enquiry', 1, ['product_id' => $box['product']['id'], 'variant_id' => $variant]);
        }
    }
    foreach (range(1, 4) as $_) {
        recordEvent('enquiry', 1, ['product_id' => $heart['product']['id'], 'variant_id' => $heart['variant']['id']]);
    }

    $this->get('/dashboard/home')->assertOk()
        ->assertSee('A peça por que mais perguntam: Caixa Redonda, em Branco e Dourado.');
});
