<?php

/*
 * core/modal.js through the product types page: what showModal() buys, and
 * what formDialog and confirmDialog wire. A button says what it is doing and
 * that it did it, a missing field is said under the field, and the toasts
 * are in the brand's navy.
 */

use Pest\Browser\Api\AwaitableWebpage as Webpage;
use Pest\Browser\Playwright\Page;

beforeEach(function () {
    signIn();
});

function typeDialogVisit(): Webpage
{
    $page = visit('/dashboard/types')->resize(1280, 900);

    return waitUntil($page, "visible('#new-type')");
}

/**
 * Bootstrap moves focus in only once the fade ends, and listens for Escape on
 * the modal itself; hide() during the show transition is dropped.
 */
function typeDialogShown(Webpage $page, string $id): Webpage
{
    return waitUntil($page, "document.getElementById('{$id}').contains(document.activeElement)");
}

function typeDialogOpenNew(Webpage $page): Webpage
{
    $page->click('#new-type');

    return waitUntil($page, "visible('#formModal')");
}

function typeDialogCreate(Webpage $page, string $name): Webpage
{
    typeDialogOpenNew($page);
    $page->fill('#formModal #tf-name', $name);
    $page->click('#formModal [data-dialog-submit]');
    waitUntil($page, "!visible('#formModal')");

    return waitUntil($page, "[...document.querySelectorAll('#type-rows tr[data-type-id]')].some(r => r.textContent.includes('{$name}'))");
}

function typeDialogIsShown(Webpage $page, string $id): bool
{
    return $page->script("() => document.getElementById('{$id}').classList.contains('show')");
}

it('starts in the first field, not on the close button', function () {
    // Bootstrap focuses the modal box itself, leaving Enter wired to "close".
    $page = typeDialogVisit();
    typeDialogOpenNew($page);
    typeDialogShown($page, 'formModal');

    waitUntil($page, "document.activeElement.id === 'tf-name'");
    expect($page->script('() => document.activeElement.id'))->toBe('tf-name');
});

it('closes on Escape and the markup stays', function () {
    // The modal staying in the DOM is why every form inside one is looked up through its own modal.
    $page = typeDialogVisit();
    typeDialogOpenNew($page);
    typeDialogShown($page, 'formModal');

    $page->keys(':focus', 'Escape');
    waitUntil($page, "!visible('#formModal')");

    $page->assertCount('#formModal', 1);
    expect(typeDialogIsShown($page, 'formModal'))->toBeFalse();
});

it('still closes on a click on the backdrop', function () {
    // Bootstrap reads the dismissal off the .modal element, the box the card floats in.
    $page = typeDialogVisit();
    typeDialogOpenNew($page);
    typeDialogShown($page, 'formModal');

    pageOf($page)->locator('#formModal')->click(['position' => ['x' => 8, 'y' => 8]]);
    waitUntil($page, "!visible('#formModal')");

    expect(typeDialogIsShown($page, 'formModal'))->toBeFalse();
});

it('does not close on a click inside the card', function () {
    $page = typeDialogVisit();
    typeDialogOpenNew($page);

    pageOf($page)->locator('#formModal .modal-body')->click(['position' => ['x' => 4, 'y' => 4]]);
    usleep(200_000);

    $page->assertVisible('#formModal');
});

it('keeps the create and edit dialogs from reading each other\'s fields', function () {
    // Both hold a #tf-name and the closed one stays in the DOM, so a lookup by id
    // alone found the create form and posted a new type instead of updating one.
    $page = typeDialogVisit();
    typeDialogCreate($page, 'Moldura');

    $page->click('#type-rows tr[data-type-id]:has-text("Moldura") >> nth=0 >> .dash-row-name');
    waitUntil($page, "visible('#formModal')");
    $page->assertValue('#formModal #tf-name', 'Moldura');

    $page->fill('#formModal #tf-name', 'Moldura grande');
    $page->click('#formModal [data-dialog-submit]');
    waitUntil($page, "!visible('#formModal')");

    $names = array_column($this->getJson('/api/product-types/')->json('product_types'), 'name');
    expect($names)->toBe(['Moldura grande'], 'an update must not create a second row');
});

it('says so on a failed submit and keeps the dialog open', function () {
    // Losing what was typed because the name is taken is the worst possible answer.
    makeProductType('Caixa');
    $page = typeDialogVisit();
    typeDialogOpenNew($page);

    $page->fill('#formModal #tf-name', 'Caixa');
    $page->click('#formModal [data-dialog-submit]');
    waitUntil($page, "visible('#toasts .toast')");

    $page->assertVisible('#formModal')
        ->assertValue('#formModal #tf-name', 'Caixa')
        ->assertSeeIn('#toasts', 'Já existe um tipo com esse nome.');
    expect($page->script("() => document.querySelector('#formModal [data-dialog-submit]').hasAttribute('aria-busy')"))
        ->toBeFalse('the spinner has to come off, or the button is dead for good');
});

it('runs the action on confirm and not on cancel', function () {
    $page = typeDialogVisit();
    typeDialogCreate($page, 'Bastidor');
    $row = '#type-rows tr[data-type-id]:has-text("Bastidor") >> nth=0';
    $delete = function () use ($page, $row) {
        $page->click("{$row} >> [data-bs-toggle=\"dropdown\"]");
        $page->click("{$row} >> .dropdown-menu [data-type-action=\"delete\"]");
    };

    $delete();
    waitUntil($page, "visible('#confirmModal')");
    typeDialogShown($page, 'confirmModal');
    $page->click('#confirmModal [data-bs-dismiss="modal"] >> nth=-1');
    waitUntil($page, "!visible('#confirmModal')");
    expect($this->getJson('/api/product-types/')->json('pagination.total'))->toBe(1, 'cancel must delete nothing');

    $delete();
    waitUntil($page, "visible('#confirmModal')");
    typeDialogShown($page, 'confirmModal');
    $page->assertAttributeContains('#confirmModal [data-dialog-confirm]', 'class', 'btn-danger');
    $page->click('#confirmModal [data-dialog-confirm]');
    waitUntil($page, "!visible('#confirmModal')");

    expect($this->getJson('/api/product-types/')->json('pagination.total'))->toBe(0);
});

// The drawing is chosen by looking at it, not by its name.
it('picks the drawing from drawn choices and saves it', function () {
    $page = typeDialogVisit();
    typeDialogOpenNew($page);
    $page->fill('#formModal #tf-name', 'Garrafeira');

    expect($page->script("() => document.querySelectorAll('#formModal .dash-icon-choices use').length"))->toBeGreaterThan(10);
    $page->click('#formModal label[title="Garrafa"]');
    $page->assertSeeIn('#formModal #tf-icon-label', 'Garrafa');
    $page->click('#formModal [data-dialog-submit]');
    waitUntil($page, "!visible('#formModal')");

    expect($this->getJson('/api/product-types/')->json('product_types.0.icon'))->toBe('bottle-wine');
});

// The radio is clipped out of sight and Bootstrap takes the label's outline
// away on focus, so the ring has to be put on the drawing the keyboard is on.
it('rings the drawing the keyboard is on', function () {
    $page = typeDialogVisit();
    typeDialogOpenNew($page);
    typeDialogShown($page, 'formModal');

    for ($i = 0; $i < 10 && ! $page->script("document.activeElement.matches('.dash-icon-choices .btn-check')"); $i++) {
        $page->keys(':focus', 'Tab');
    }

    expect($page->script('getComputedStyle(document.activeElement.nextElementSibling).outlineStyle'))->toBe('solid');
});

it('keeps what was typed when the session ends mid-edit, and says how to go on', function () {
    // It used to reload into the login page and drop the form.
    $page = typeDialogVisit();
    typeDialogOpenNew($page);
    $page->fill('#formModal #tf-name', 'Bastidor');

    $page->script(<<<'JS'
        () => fetch('/api/auth/logout', { method: 'POST', headers: { 'X-Requested-With': 'fetch' } })
        JS);
    $page->click('#formModal [data-dialog-submit]');
    waitUntil($page, "visible('#toasts .toast a[href=\"/auth\"]')");

    $page->assertVisible('#formModal')
        ->assertValue('#formModal #tf-name', 'Bastidor')
        ->assertPathIs('/dashboard/types')
        ->assertSeeIn('#toasts', 'A sessão terminou');
});

it('marks the field the server refused', function () {
    $page = typeDialogVisit();
    typeDialogOpenNew($page);

    // The input holds the server's limit; past it, as only a script could get, the server's refusal is marked.
    $page->assertAttribute('#formModal #tf-name', 'maxlength', '120');
    $page->script("() => document.querySelector('#formModal #tf-name').removeAttribute('maxlength')");
    $page->fill('#formModal #tf-name', str_repeat('a', 121));
    $page->click('#formModal [data-dialog-submit]');
    waitUntil($page, "document.querySelector('#formModal #tf-name').getAttribute('aria-invalid') === 'true'");

    $page->assertSeeIn('#toasts', 'Não ficou guardado.');
});

it('says the button is at work, then that it is done, before the dialog closes', function () {
    $page = typeDialogShown(typeDialogOpenNew(typeDialogVisit()), 'formModal');
    // Holds the save back, so the busy words can be read.
    $page->script(<<<'JS'
        const real = window.fetch;
        window.fetch = (url, options) => options?.method === 'POST'
            ? new Promise((done) => setTimeout(() => done(real(url, options)), 800))
            : real(url, options);
    JS);
    $page->type('#tf-name', 'Caixa');
    $page->click('#formModal [data-dialog-submit]');

    $button = "document.querySelector('#formModal [data-dialog-submit]')";
    waitUntil($page, "{$button}.getAttribute('aria-busy') === 'true' && {$button}.textContent.trim() === 'A criar…'");
    waitUntil($page, "{$button}.classList.contains('is-done') && {$button}.textContent.trim() === 'Criado'");
    waitUntil($page, "!visible('#formModal')");
    $page->assertSeeIn('#type-rows', 'Caixa');
});

it('says a missing name under the field, not in a toast', function () {
    $page = typeDialogShown(typeDialogOpenNew(typeDialogVisit()), 'formModal');
    $page->click('#formModal [data-dialog-submit]');

    waitUntil($page, "document.getElementById('tf-name-error')?.textContent === 'Falta o nome do tipo.'");
    expect($page->script("document.getElementById('tf-name').getAttribute('aria-invalid')"))->toBe('true')
        ->and($page->script("document.getElementById('tf-name').getAttribute('aria-describedby')"))->toBe('tf-name-error')
        ->and($page->script('document.activeElement.id'))->toBe('tf-name')
        ->and($page->script("document.querySelectorAll('#toasts .toast').length"))->toBe(0);
});

it('takes the message and its description away once the field is filled', function () {
    $page = typeDialogShown(typeDialogOpenNew(typeDialogVisit()), 'formModal');
    $page->click('#formModal [data-dialog-submit]');
    waitUntil($page, "document.getElementById('tf-name-error') !== null");

    $page->script(<<<'JS'
        const real = window.fetch;
        window.fetch = (url, options) => options?.method === 'POST'
            ? new Promise((done) => setTimeout(() => done(real(url, options)), 800))
            : real(url, options);
    JS);
    $page->type('#tf-name', 'Caixa');
    $page->click('#formModal [data-dialog-submit]');

    waitUntil($page, "document.querySelector('#formModal [data-dialog-submit]').getAttribute('aria-busy') === 'true'");
    expect($page->script("document.getElementById('tf-name-error')"))->toBeNull()
        ->and($page->script("document.getElementById('tf-name').hasAttribute('aria-describedby')"))->toBeFalse()
        ->and($page->script("document.getElementById('tf-name').hasAttribute('aria-invalid')"))->toBeFalse();
});

it('shows news in a navy toast with a tick, and keeps an error until it is closed', function () {
    $page = typeDialogVisit();
    $page->script(<<<'JS'
        import('/static/js/core/notify.js').then(({ Notify }) => {
            Notify.success('Pronto, ficou guardado.');
            Notify.error('Não ficou guardado.');
        });
    JS);

    waitUntil($page, "document.querySelectorAll('#toasts .toast.show').length === 2");
    expect($page->script("[...document.querySelectorAll('#toasts .toast')].map(t => [t.classList.contains('is-error') ? 'is-error' : 'is-success', bootstrap.Toast.getInstance(t)._config.autohide])"))
        ->toBe([['is-success', true], ['is-error', false]]);
});
