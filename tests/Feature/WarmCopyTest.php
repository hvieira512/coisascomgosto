<?php

/*
 * What the server draws in the warm voice: the enquiry under a piece, the
 * way to ask without a WhatsApp number, and the error pages.
 */

use App\Models\Contact;
use Illuminate\Support\Facades\Route;

it('asks about the piece and says asking commits to nothing, before the script runs', function () {
    Contact::updateOrCreate(['id' => 1], ['whatsapp' => '939320334']);
    $piece = pieceWithVariant();

    $this->get("/products/{$piece['product']['id']}")->assertOk()
        ->assertSee('Perguntar por esta peça')
        ->assertSee('Abre o WhatsApp com a peça e a cor já escritas. Sem compromisso: perguntar não é encomendar.');
});

it('offers an e-mail with the piece in the subject when the shop has no WhatsApp number', function () {
    Contact::updateOrCreate(['id' => 1], ['whatsapp' => null, 'email' => 'geral@example.com']);
    $piece = pieceWithVariant('Caixa Redonda');

    $this->get("/products/{$piece['product']['id']}")->assertOk()
        ->assertSee('href="mailto:geral@example.com?subject=Caixa%20Redonda"', false)
        ->assertSee('Escrever-nos por e-mail')
        ->assertDontSee('id="enquiry-link"', false);
});

it('says a missing piece may still be asked about', function () {
    $this->get('/products/999999')->assertNotFound()->assertSee('Esta peça já não está no catálogo.');
});

it('says a lost page may have moved', function () {
    $this->get('/nada-aqui')->assertNotFound()->assertSee('Não encontrámos esta página.');
});

it('tells a server error it was not the visitor, with a way to try again and to write', function () {
    Route::get('/falha-de-teste', fn () => abort(500));

    $this->get('/falha-de-teste')->assertStatus(500)
        ->assertSee('Algo falhou do nosso lado.')
        ->assertSee('Não foi nada que tenha feito.')
        ->assertSee('href="'.url('/falha-de-teste').'"', false)
        ->assertSee('href="#contacts"', false);
});
