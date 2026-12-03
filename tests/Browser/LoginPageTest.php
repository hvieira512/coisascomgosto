<?php

/*
 * The login page asks for the username and the password together, in one
 * form, and says which of the two was wrong.
 */

function loginPageSubmit(string $username, string $password)
{
    $page = visit('/auth');
    $page->fill('#usernameField', $username);
    $page->fill('#passwordField', $password);
    $page->click('#submitBtn');

    return $page;
}

it('signs an account in with its name and password', function () {
    makeUser('alice', 'Passw0rd!');

    loginPageSubmit('alice', 'Passw0rd!')
        ->assertPathIs('/dashboard/home')->assertSee('Eis o que se passou na loja.')->assertNoJavaScriptErrors();
});

it('says so when the password is wrong', function () {
    makeUser('alice', 'Passw0rd!');

    loginPageSubmit('alice', 'errada')->assertSee('A palavra-passe não está certa.')->assertPathIs('/auth');
});

// Accounts are made from the console; the page used to offer anyone one.
it('tells an unknown name there is no such account, and offers nothing else', function () {
    loginPageSubmit('bea', 'qualquer')
        ->assertSee('Não encontrámos esse utilizador.')
        ->assertMissing('#emailField')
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
