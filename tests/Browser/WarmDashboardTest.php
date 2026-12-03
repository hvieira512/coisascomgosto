<?php

/*
 * The dashboard in the warm voice: a button that says what it is doing and
 * that it did it, a missing field said under the field, a home page that
 * fails in place, and toasts in the brand's navy.
 */

beforeEach(function () {
    signIn();
});

function warmDashboardTypes()
{
    $page = waitUntil(visit('/dashboard/types')->resize(1280, 900), "visible('#new-type')");
    $page->click('#new-type');

    return waitUntil($page, "document.getElementById('newTypeModal').contains(document.activeElement)");
}

it('says the button is at work, then that it is done, before the dialog closes', function () {
    $page = warmDashboardTypes();
    // Holds the save back, so the busy words can be read.
    $page->script(<<<'JS'
        const real = window.fetch;
        window.fetch = (url, options) => options?.method === 'POST'
            ? new Promise((done) => setTimeout(() => done(real(url, options)), 800))
            : real(url, options);
    JS);
    $page->type('#tf-name', 'Caixa');
    $page->click('#newTypeModal [data-dialog-submit]');

    $button = "document.querySelector('#newTypeModal [data-dialog-submit]')";
    waitUntil($page, "{$button}.getAttribute('aria-busy') === 'true' && {$button}.textContent.trim() === 'A criar…'");
    waitUntil($page, "{$button}.classList.contains('is-done') && {$button}.textContent.trim() === 'Criado'");
    waitUntil($page, "!visible('#newTypeModal')");
    $page->assertSeeIn('#type-rows', 'Caixa');
});

it('says a missing name under the field, not in a toast', function () {
    $page = warmDashboardTypes();
    $page->click('#newTypeModal [data-dialog-submit]');

    waitUntil($page, "document.getElementById('tf-name-error')?.textContent === 'Falta o nome do tipo.'");
    expect($page->script("document.getElementById('tf-name').getAttribute('aria-invalid')"))->toBe('true')
        ->and($page->script("document.getElementById('tf-name').getAttribute('aria-describedby')"))->toBe('tf-name-error')
        ->and($page->script('document.activeElement.id'))->toBe('tf-name')
        ->and($page->script("document.querySelectorAll('#toasts .toast').length"))->toBe(0);
});

it('shows news in a navy toast with a tick, and keeps an error until it is closed', function () {
    $page = waitUntil(visit('/dashboard/types')->resize(1280, 900), "visible('#new-type')");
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

it('says in place when the shop\'s figures would not come, and asks again', function () {
    $page = waitUntil(visit('/dashboard/home')->resize(1280, 900), "document.querySelector('#totals [data-figure]') !== null");
    $page->script(<<<'JS'
        window.realFetch = window.fetch;
        window.fetch = (url, options) => String(url).includes('/analytics')
            ? Promise.reject(new TypeError('offline'))
            : window.realFetch(url, options);
    JS);
    $page->click('label[for=days-30]');

    waitUntil($page, "visible('#totals [data-retry]')");
    $page->assertSeeIn('#totals', 'Não conseguimos abrir os números da loja.');

    $page->script('window.fetch = window.realFetch');
    $page->click('#totals [data-retry]');
    waitUntil($page, "document.querySelector('#totals [data-figure]') !== null");
});

it('takes the message and its description away once the field is filled', function () {
    $page = warmDashboardTypes();
    $page->click('#newTypeModal [data-dialog-submit]');
    waitUntil($page, "document.getElementById('tf-name-error') !== null");

    $page->script(<<<'JS'
        const real = window.fetch;
        window.fetch = (url, options) => options?.method === 'POST'
            ? new Promise((done) => setTimeout(() => done(real(url, options)), 800))
            : real(url, options);
    JS);
    $page->type('#tf-name', 'Caixa');
    $page->click('#newTypeModal [data-dialog-submit]');

    waitUntil($page, "document.querySelector('#newTypeModal [data-dialog-submit]').getAttribute('aria-busy') === 'true'");
    expect($page->script("document.getElementById('tf-name-error')"))->toBeNull()
        ->and($page->script("document.getElementById('tf-name').hasAttribute('aria-describedby')"))->toBeFalse()
        ->and($page->script("document.getElementById('tf-name').hasAttribute('aria-invalid')"))->toBeFalse();
});
