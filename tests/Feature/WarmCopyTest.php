<?php

/*
 * What the server draws in the warm voice: the enquiry under a piece, the
 * way to ask without a WhatsApp number, and the error pages.
 */

use App\Models\Contact;
use Illuminate\Support\Facades\Route;

it('offers an e-mail with the piece in the subject when the shop has no WhatsApp number', function () {
    Contact::updateOrCreate(['id' => 1], ['whatsapp' => null, 'email' => 'geral@example.com']);
    $piece = pieceWithVariant('Caixa Redonda');

    $this->get("/products/{$piece['product']['id']}")->assertOk()
        ->assertSee('href="mailto:geral@example.com?subject=Caixa%20Redonda"', false)
        ->assertSee('Escrever-nos por e-mail')
        ->assertDontSee('id="enquiry-link"', false);
});

it('tells a server error it was not the visitor, with a way to try again and to write', function () {
    Route::get('/falha-de-teste', fn () => abort(500));

    $this->get('/falha-de-teste')->assertStatus(500)
        ->assertSee('Algo falhou do nosso lado.')
        ->assertSee('Não foi nada que tenha feito.')
        ->assertSee('href="'.url('/falha-de-teste').'"', false)
        ->assertSee('href="#contacts"', false);
});
