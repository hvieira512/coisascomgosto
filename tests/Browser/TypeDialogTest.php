<?php

/*
 * core/modal.js through the product types page: what showModal() buys, and
 * what formDialog and confirmDialog wire.
 */

use Pest\Browser\Api\AwaitableWebpage as Webpage;
use Pest\Browser\Playwright\Page;

beforeEach(function () {
    signIn();
});

/** Pest's Webpage has no position-aware click; the Playwright page it wraps does. */
function typeDialogRaw(Webpage $page): Page
{
    return (fn () => $this->page)->call($page);
}

/** Poll a JS expression in the page until it is truthy. */
function typeDialogWaitFor(Webpage $page, string $condition): Webpage
{
    $label = json_encode($condition);
    $budget = BROWSER_WAIT_SECONDS * 1000;
    $page->script(<<<JS
        () => new Promise((resolve, reject) => {
            const visible = (selector) => !!document.querySelector(selector)?.checkVisibility({ visibilityProperty: true });
            const until = Date.now() + {$budget};
            const tick = async () => {
                let ok = false;
                try { ok = await (async () => ($condition))(); } catch (e) {}
                if (ok) return resolve(true);
                if (Date.now() > until) return reject(new Error('Timed out waiting for: ' + {$label}));
                setTimeout(tick, 25);
            };
            tick();
        })
        JS);

    return $page;
}

function typeDialogVisit(): Webpage
{
    $page = visit('/dashboard/types')->resize(1280, 900);

    return typeDialogWaitFor($page, "visible('#new-type')");
}

/**
 * Bootstrap moves focus in only once the fade ends, and listens for Escape on
 * the modal itself; hide() during the show transition is dropped.
 */
function typeDialogShown(Webpage $page, string $id): Webpage
{
    return typeDialogWaitFor($page, "document.getElementById('{$id}').contains(document.activeElement)");
}

function typeDialogOpenNew(Webpage $page): Webpage
{
    $page->click('#new-type');

    return typeDialogWaitFor($page, "visible('#newTypeModal')");
}

function typeDialogCreate(Webpage $page, string $name): Webpage
{
    typeDialogOpenNew($page);
    $page->fill('#newTypeModal #tf-name', $name);
    $page->click('#newTypeModal [data-dialog-submit]');
    typeDialogWaitFor($page, "!visible('#newTypeModal')");

    return typeDialogWaitFor($page, "[...document.querySelectorAll('#type-rows li[data-type-id]')].some(r => r.textContent.includes('{$name}'))");
}

function typeDialogIsShown(Webpage $page, string $id): bool
{
    return $page->script("() => document.getElementById('{$id}').classList.contains('show')");
}

it('starts in the first field, not on the close button', function () {
    // Bootstrap focuses the modal box itself, leaving Enter wired to "close".
    $page = typeDialogVisit();
    typeDialogOpenNew($page);
    typeDialogShown($page, 'newTypeModal');

    typeDialogWaitFor($page, "document.activeElement.id === 'tf-name'");
    expect($page->script('() => document.activeElement.id'))->toBe('tf-name');
});

it('closes on Escape and the markup stays', function () {
    // The modal staying in the DOM is why every form inside one is looked up through its own modal.
    $page = typeDialogVisit();
    typeDialogOpenNew($page);
    typeDialogShown($page, 'newTypeModal');

    $page->keys(':focus', 'Escape');
    typeDialogWaitFor($page, "!visible('#newTypeModal')");

    $page->assertCount('#newTypeModal', 1);
    expect(typeDialogIsShown($page, 'newTypeModal'))->toBeFalse();
});

it('still closes on a click on the backdrop', function () {
    // Bootstrap reads the dismissal off the .modal element, the box the card floats in.
    $page = typeDialogVisit();
    typeDialogOpenNew($page);
    typeDialogShown($page, 'newTypeModal');

    typeDialogRaw($page)->locator('#newTypeModal')->click(['position' => ['x' => 8, 'y' => 8]]);
    typeDialogWaitFor($page, "!visible('#newTypeModal')");

    expect(typeDialogIsShown($page, 'newTypeModal'))->toBeFalse();
});

it('does not close on a click inside the card', function () {
    $page = typeDialogVisit();
    typeDialogOpenNew($page);

    typeDialogRaw($page)->locator('#newTypeModal .modal-body')->click(['position' => ['x' => 4, 'y' => 4]]);
    usleep(200_000);

    $page->assertVisible('#newTypeModal');
});

it('keeps the create and edit dialogs from reading each other\'s fields', function () {
    // Both hold a #tf-name and the closed one stays in the DOM, so a lookup by id
    // alone found the create form and posted a new type instead of updating one.
    $page = typeDialogVisit();
    typeDialogCreate($page, 'Moldura');

    $page->click('#type-rows li[data-type-id]:has-text("Moldura") >> nth=0 >> .dash-row-name');
    typeDialogWaitFor($page, "visible('#editTypeModal')");
    $page->assertValue('#editTypeModal #tf-name', 'Moldura');

    $page->fill('#editTypeModal #tf-name', 'Moldura grande');
    $page->click('#editTypeModal [data-dialog-submit]');
    typeDialogWaitFor($page, "!visible('#editTypeModal')");

    $names = array_column($this->getJson('/api/product-types/')->json('product_types'), 'name');
    expect($names)->toBe(['Moldura grande'], 'an update must not create a second row');
});

it('says so on a failed submit and keeps the dialog open', function () {
    // Losing what was typed because the name is taken is the worst possible answer.
    makeProductType('Caixa');
    $page = typeDialogVisit();
    typeDialogOpenNew($page);

    $page->fill('#newTypeModal #tf-name', 'Caixa');
    $page->click('#newTypeModal [data-dialog-submit]');
    typeDialogWaitFor($page, "visible('#toasts .toast')");

    $page->assertVisible('#newTypeModal')
        ->assertValue('#newTypeModal #tf-name', 'Caixa')
        ->assertSeeIn('#toasts', 'Já existe um tipo com esse nome.');
    expect($page->script("() => document.querySelector('#newTypeModal [data-dialog-submit]').hasAttribute('aria-busy')"))
        ->toBeFalse('the spinner has to come off, or the button is dead for good');
});

it('runs the action on confirm and not on cancel', function () {
    $page = typeDialogVisit();
    typeDialogCreate($page, 'Bastidor');
    $row = '#type-rows li[data-type-id]:has-text("Bastidor") >> nth=0';
    $delete = function () use ($page, $row) {
        $page->click("{$row} >> [data-bs-toggle=\"dropdown\"]");
        $page->click("{$row} >> .dropdown-menu [data-type-action=\"delete\"]");
    };

    $delete();
    typeDialogWaitFor($page, "visible('#deleteTypeModal')");
    typeDialogShown($page, 'deleteTypeModal');
    $page->click('#deleteTypeModal [data-bs-dismiss="modal"] >> nth=-1');
    typeDialogWaitFor($page, "!visible('#deleteTypeModal')");
    expect($this->getJson('/api/product-types/')->json('pagination.total'))->toBe(1, 'cancel must delete nothing');

    $delete();
    typeDialogWaitFor($page, "visible('#deleteTypeModal')");
    typeDialogShown($page, 'deleteTypeModal');
    $page->assertAttributeContains('#deleteTypeModal [data-dialog-confirm]', 'class', 'btn-danger');
    $page->click('#deleteTypeModal [data-dialog-confirm]');
    typeDialogWaitFor($page, "!visible('#deleteTypeModal')");

    expect($this->getJson('/api/product-types/')->json('pagination.total'))->toBe(0);
});

// The drawing is chosen by looking at it, not by its name.
it('picks the drawing from drawn choices and saves it', function () {
    $page = typeDialogVisit();
    typeDialogOpenNew($page);
    $page->fill('#newTypeModal #tf-name', 'Garrafeira');

    expect($page->script("() => document.querySelectorAll('#newTypeModal .dash-icon-choices use').length"))->toBeGreaterThan(10);
    $page->click('#newTypeModal label[title="Garrafa"]');
    $page->assertSeeIn('#newTypeModal #tf-icon-label', 'Garrafa');
    $page->click('#newTypeModal [data-dialog-submit]');
    typeDialogWaitFor($page, "!visible('#newTypeModal')");

    expect($this->getJson('/api/product-types/')->json('product_types.0.icon'))->toBe('bottle-wine');
});

it('keeps what was typed when the session ends mid-edit, and says how to go on', function () {
    // It used to reload into the login page and drop the form.
    $page = typeDialogVisit();
    typeDialogOpenNew($page);
    $page->fill('#newTypeModal #tf-name', 'Bastidor');

    $page->script(<<<'JS'
        () => fetch('/api/auth/logout', { method: 'POST', headers: { 'X-Requested-With': 'fetch' } })
        JS);
    $page->click('#newTypeModal [data-dialog-submit]');
    typeDialogWaitFor($page, "visible('#toasts .toast a[href=\"/auth\"]')");

    $page->assertVisible('#newTypeModal')
        ->assertValue('#newTypeModal #tf-name', 'Bastidor')
        ->assertPathIs('/dashboard/types')
        ->assertSeeIn('#toasts', 'A sessão terminou');
});

it('marks the field the server refused', function () {
    $page = typeDialogVisit();
    typeDialogOpenNew($page);

    // The input holds the server's limit; past it, as only a script could get, the server's refusal is marked.
    $page->assertAttribute('#newTypeModal #tf-name', 'maxlength', '180');
    $page->script("() => document.querySelector('#newTypeModal #tf-name').removeAttribute('maxlength')");
    $page->fill('#newTypeModal #tf-name', str_repeat('a', 181));
    $page->click('#newTypeModal [data-dialog-submit]');
    typeDialogWaitFor($page, "document.querySelector('#newTypeModal #tf-name').getAttribute('aria-invalid') === 'true'");

    $page->assertSeeIn('#toasts', 'Não foi possível guardar.');
});
