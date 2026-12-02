<?php

use App\Models\Contact;

// Truncation runs before a browser test, not after, and the contacts row is seeded
// rather than truncated away: left filled, it would leak into the feature tests.
afterEach(fn () => Contact::shop()?->update(['seller_name' => null, 'seller_nif' => null]));

it('fits a phone without scrolling sideways', function (string $path, int $width) {
    Contact::shop()->update(['seller_name' => 'Fernando Teste', 'seller_nif' => '123456789']);

    $page = visit($path, ['viewport' => ['width' => $width, 'height' => 800]]);

    $page->assertSee('Informação legal')->assertNoJavaScriptErrors();
    expect($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse();
})->with(['/terms', '/privacy', '/'])->with([320, 390]);

it('refuses a NIF with a wrong check digit before saving, and saves a right one', function () {
    signIn(makeUser('legal'));
    $page = visit('/dashboard/contacts');
    waitUntil($page, "document.getElementById('cf-email').value !== ''");

    $page->fill('#cf-seller_name', 'Fernando Teste');
    $page->fill('#cf-seller_nif', '123456780');
    $page->click('#contact-save');
    expect($page->script("document.getElementById('cf-seller_nif').validationMessage"))->toBe('NIF inválido: confirme os nove algarismos.');
    $page->wait(0.3);
    expect(Contact::shop()->seller_nif)->toBeNull();

    $page->fill('#cf-seller_nif', '123 456 789');
    $page->click('#contact-save');
    $page->assertSee('Contactos actualizados.');
    expect(Contact::shop()->only('seller_name', 'seller_nif'))->toBe(['seller_name' => 'Fernando Teste', 'seller_nif' => '123456789']);
});
