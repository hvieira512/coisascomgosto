<?php

/*
 * Signing in: a refusal is said under the field it is about, and success
 * goes straight to the dashboard, which does the greeting.
 */

function warmLoginSubmit(string $username, string $password)
{
    $page = visit('/auth');
    $page->fill('#usernameField', $username);
    $page->fill('#passwordField', $password);
    $page->click('#submitBtn');

    return $page;
}

it('says a wrong password under the password, and marks it', function () {
    makeUser('alice', 'Passw0rd!');
    $page = warmLoginSubmit('alice', 'errada');

    waitUntil($page, "document.getElementById('password-error').textContent.startsWith('A palavra-passe não está certa.')");
    expect($page->script("document.getElementById('passwordField').getAttribute('aria-invalid')"))->toBe('true')
        ->and($page->script("document.getElementById('username-error').textContent"))->toBe('')
        ->and($page->script('document.activeElement.id'))->toBe('passwordField');
});

it('says an unknown name under the name', function () {
    $page = warmLoginSubmit('bea', 'qualquer');

    waitUntil($page, "document.getElementById('username-error').textContent === 'Não encontrámos esse utilizador. Confirme como está escrito.'");
    expect($page->script("document.getElementById('usernameField').getAttribute('aria-invalid')"))->toBe('true');
});

it('greets on arrival rather than with a toast', function () {
    makeUser('alice', 'Passw0rd!');
    $page = warmLoginSubmit('alice', 'Passw0rd!');

    $page->assertPathIs('/dashboard/home')->assertMissing('#toasts .toast')->assertNoJavaScriptErrors();
});
