<?php

/*
 * The login page asks for the username and the password together, in one
 * form, and says which of the two was wrong, under the field it is about.
 * Success goes straight to the dashboard, which does the greeting.
 */

function loginPageSubmit(string $username, string $password)
{
    $page = visit('/auth');
    $page->fill('#usernameField', $username);
    $page->fill('#passwordField', $password);
    $page->click('#submitBtn');

    return $page;
}

it('signs an account in with its name and password, and greets on arrival rather than with a toast', function () {
    makeUser('alice', 'Passw0rd!');

    loginPageSubmit('alice', 'Passw0rd!')
        ->assertPathIs('/dashboard/home')->assertSee('Eis o que se passou na loja.')
        ->assertMissing('#toasts .toast')->assertNoJavaScriptErrors();
});

it('says a wrong password under the password, and marks it', function () {
    makeUser('alice', 'Passw0rd!');
    $page = loginPageSubmit('alice', 'errada');

    waitUntil($page, "document.getElementById('password-error').textContent.startsWith('A palavra-passe não está certa.')");
    expect($page->script("document.getElementById('passwordField').getAttribute('aria-invalid')"))->toBe('true')
        ->and($page->script("document.getElementById('username-error').textContent"))->toBe('')
        ->and($page->script('document.activeElement.id'))->toBe('passwordField');
    $page->assertPathIs('/auth');
});

// Accounts are made from the console; the page used to offer anyone one.
it('tells an unknown name under the name there is no such account, and offers nothing else', function () {
    $page = loginPageSubmit('bea', 'qualquer');

    waitUntil($page, "document.getElementById('username-error').textContent === 'Não encontrámos esse utilizador. Confirme como está escrito.'");
    expect($page->script("document.getElementById('usernameField').getAttribute('aria-invalid')"))->toBe('true');
    $page->assertMissing('#emailField')
        ->assertPathIs('/auth')
        ->assertNoJavaScriptErrors();
});

it('asks for the password before sending anything', function () {
    $page = visit('/auth');
    $page->fill('#usernameField', 'alice');
    $page->click('#submitBtn');

    expect($page->script('document.activeElement.id'))->toBe('passwordField');
    $page->assertPathIs('/auth');
});

it('shows and hides the password on request', function () {
    $page = visit('/auth');
    $page->fill('#passwordField', 'segredo');

    $page->click('#revealPassword');
    $page->assertAttribute('#passwordField', 'type', 'text')
        ->assertAttribute('#revealPassword', 'aria-pressed', 'true')
        ->assertAttribute('#revealPassword', 'aria-label', 'Esconder palavra-passe');

    $page->click('#revealPassword');
    $page->assertAttribute('#passwordField', 'type', 'password')
        ->assertAttribute('#revealPassword', 'aria-pressed', 'false');
});

it('sends the password as typed, spaces and all', function () {
    makeUser('alice', ' pad pass ');

    loginPageSubmit('alice', ' pad pass ')->assertPathIs('/dashboard/home');
});
