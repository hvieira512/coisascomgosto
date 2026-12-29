<?php

/*
 * core/steps.js, core/modal.js and core/photo-picker.js, run in a real browser
 * through the products page: the create wizard, its colour chips and photo
 * slots, the edit dialog's colour panel, and a confirm raised over it. A real
 * browser because the bugs these catch are layout and cascade ones — a class
 * rule's display once outranked [hidden] and the Voltar button never hid.
 */

use Pest\Browser\Api\AwaitableWebpage as Webpage;
use Pest\Browser\Playwright\Page;

beforeEach(function () {
    signIn();
    makeProductType('Caixa');
});

function productDialogJs(Webpage $page, string $expression): mixed
{
    return $page->script("() => {$expression}");
}

function productDialogVisible(Webpage $page, string $selector): bool
{
    return pageOf($page)->unstrict(fn (Page $raw) => $raw->locator($selector)->isVisible());
}

function productDialogCount(Webpage $page, string $selector): int
{
    return pageOf($page)->unstrict(fn (Page $raw) => $raw->locator($selector)->count());
}

function productDialogVisit(): Webpage
{
    $page = visit('/dashboard/products')->resize(1280, 900);
    waitUntil($page, "visible('#new-product')");

    return $page;
}

/** Bootstrap moves focus in only when the 300ms slide ends; clicking a moving footer once advanced twice. */
function productDialogShown(Webpage $page, string $id): Webpage
{
    return waitUntil($page, "document.getElementById('{$id}').contains(document.activeElement)");
}

function productDialogOpenWizard(Webpage $page): Webpage
{
    $page->click('#new-product');

    return productDialogShown($page, 'newProductModal');
}

function productDialogFillIdentity(Webpage $page, string $name = 'Caixa Redonda'): Webpage
{
    $page->fill('#newProductModal [name="name"]', $name);

    return productDialogSelectType($page);
}

function productDialogSelectType(Webpage $page): Webpage
{
    waitUntil($page, "[...document.querySelectorAll('#newProductModal [name=\"type_id\"] option')].some(o => o.textContent.trim() === 'Caixa')");

    return $page->select('#newProductModal [name="type_id"]', 'Caixa');
}

function productDialogNextLabel(Webpage $page): string
{
    return productDialogJs($page, "document.querySelector('#newProductModal [data-step-next]').innerText.trim()");
}

function productDialogStepLabel(Webpage $page): string
{
    return productDialogJs($page, "document.querySelector('#newProductModal [data-step-label]').textContent");
}

/** Each advance is confirmed before the next click, so an overshoot fails here rather than creating the piece. */
function productDialogNext(Webpage $page, int $toStep): Webpage
{
    $page->click('#newProductModal [data-step-next]');

    return waitUntil($page, "document.querySelector('#newProductModal [data-step-label]').textContent.includes('Passo {$toStep} de 2')");
}

function productDialogToColourStep(Webpage $page): Webpage
{
    productDialogOpenWizard($page);
    productDialogFillIdentity($page);

    return productDialogNext($page, 2);
}

/** From the last step: write, and wait for the hand-over to the edit dialog. */
function productDialogFinish(Webpage $page): Webpage
{
    expect(productDialogNextLabel($page))->toBe('Criar peça');
    $page->click('#newProductModal [data-step-next]');

    return waitUntil($page, "visible('#editProductModal')");
}

function productDialogToTheEnd(Webpage $page): Webpage
{
    productDialogNext($page, 2);

    return productDialogFinish($page);
}

/** The editor's active tab, by its key rather than its words (the colours tab carries a count). */
function productDialogActiveTab(Webpage $page): string
{
    return productDialogJs($page, "document.querySelector('#editProductModal #edit-tabs .nav-link.active').closest('[data-tab]').dataset.tab");
}

function productDialogChip(string $name): string
{
    return "#newProductModal .variant-choice:has-text(\"{$name}\")";
}

function productDialogPhotoFile(string $name): string
{
    $path = sys_get_temp_dir().'/ccg-dialog-'.$name;
    file_put_contents($path, photo($name)->getContent());

    return $path;
}

/** Choose a photograph in $scope's empty slot, the way the file dialog would. */
function productDialogPutPhoto(Webpage $page, string $scope, string $name): Webpage
{
    $page->attach("{$scope} >> .photo-slot:not(.is-filled) input[type=\"file\"]", productDialogPhotoFile($name));

    return $page;
}

function productDialogTotal(): int
{
    return test()->getJson('/api/products/')->json('pagination.total');
}

/** Create a piece, optionally in a colour, and land on its colours panel. */
function productDialogOpenColours(bool $colours = true): Webpage
{
    $page = productDialogVisit();
    productDialogToColourStep($page);
    if ($colours) {
        $page->click('#newProductModal .variant-choice >> nth=0');
    }

    return productDialogFinish($page);
}

describe('the step dialog', function () {
    it('keeps the first step\'s required fields', function () {
        $page = productDialogVisit();
        productDialogOpenWizard($page);

        $page->click('#newProductModal [data-step-next]');
        waitUntil($page, "document.querySelector('#newProductModal .field-error')?.textContent === 'Falta o nome da peça.'");
        expect(productDialogStepLabel($page))->toContain('Passo 1 de 2');

        $page->fill('#newProductModal [name="name"]', 'Caixa Redonda');
        $page->click('#newProductModal [data-step-next]');
        waitUntil($page, "document.querySelector('#newProductModal .field-error')?.textContent === 'Falta escolher o tipo.'");
        expect(productDialogStepLabel($page))->toContain('Passo 1 de 2');
    });

    // A piece is on the storefront the moment its row exists, with no draft flag.
    it('swaps the group on screen when advancing, keeps every answer going back, and writes nothing until the end', function () {
        $page = productDialogVisit();
        productDialogOpenWizard($page);
        // Real visibility, not the attribute: a class rule's display once outranked [hidden].
        expect(productDialogVisible($page, '#newProductModal [data-step-back]'))->toBeFalse();
        productDialogFillIdentity($page);
        productDialogNext($page, 2);
        expect(productDialogTotal())->toBe(0, 'reaching the last step must not create it');

        expect($page->attribute('#newProductModal [data-step-progress]', 'aria-valuenow'))->toBe('2')
            ->and(productDialogVisible($page, '#newProductModal [name="name"]'))->toBeFalse()
            ->and(productDialogVisible($page, '#newProductModal [data-step="variants"]'))->toBeTrue()
            ->and(productDialogVisible($page, '#newProductModal [data-step-back]'))->toBeTrue()
            ->and(productDialogNextLabel($page))->toBe('Criar peça')
            // The second question is in the title, about the piece named.
            ->and(trim($page->text('#newProductModal-title')))->toBe('Em que cores se faz?')
            ->and(trim($page->text('#newProductModal [data-step-summary]')))->toBe('Caixa Redonda · Caixa');

        // The groups stay in the DOM precisely so the answers survive going back.
        $page->click('#newProductModal [data-step-back]');
        expect(trim($page->text('#newProductModal-title')))->toBe('Nova peça');
        $page->assertValue('#newProductModal [name="name"]', 'Caixa Redonda');

        productDialogNext($page, 2);
        $page->assertValue('#newProductModal [name="name"]', 'Caixa Redonda');

        $page->keys(':focus', 'Escape');
        waitUntil($page, "!visible('#newProductModal')");
        expect(productDialogTotal())->toBe(0, 'abandoning the wizard must not create it');
    });

    it('writes once on the last step and opens the piece for the rest', function () {
        $page = productDialogVisit();
        productDialogOpenWizard($page);
        productDialogFillIdentity($page);
        productDialogToTheEnd($page);

        $body = $this->getJson('/api/products/')->json();
        expect($body['pagination']['total'])->toBe(1)
            ->and($body['products'][0]['name'])->toBe('Caixa Redonda');

        // No colours chosen, so nothing waits for a photograph: the details are
        // next, both groups at once and no steps.
        expect(productDialogActiveTab($page))->toBe('details')
            ->and(productDialogVisible($page, '#editProductModal [name="name"]'))->toBeTrue()
            ->and(productDialogVisible($page, '#editProductModal [name="description"]'))->toBeTrue()
            ->and(productDialogCount($page, '#editProductModal [data-step-label]'))->toBe(0);
        $page->assertNoJavaScriptErrors();
    });
});

describe('choosing colours while creating', function () {
    // A variant needs a product id, so the choice is held in the page and posted
    // once the product exists — without weakening "nothing is written until the end".
    beforeEach(function () {
        $white = makeColor('Branco', '#FFFFFF');
        $gold = makeColor('Dourado', '#C8A24B');
        $black = makeColor('Preto', '#111111');
        makeColorSet('Branco e Dourado', [$white['id'], $gold['id']]);
        makeColorSet('Preto e Dourado', [$black['id'], $gold['id']]);
    });

    it('attaches the chosen colours and opens them waiting for photographs', function () {
        $page = productDialogVisit();
        productDialogToColourStep($page);
        $page->click(productDialogChip('Branco e Dourado'));
        $page->click(productDialogChip('Preto e Dourado'));
        $page->assertSeeIn('#newProductModal #variant-chosen', '2 escolhidos');
        productDialogFinish($page);

        $names = collect($this->getJson('/api/products/')->json('products.0.variants'))
            ->pluck('color_set.name')->sort()->values()->all();
        expect($names)->toBe(['Branco e Dourado', 'Preto e Dourado'])
            ->and(productDialogActiveTab($page))->toBe('variants')
            ->and(productDialogCount($page, '#editProductModal [data-variant-block]'))->toBe(2);
        $page->assertNoJavaScriptErrors();
    });
});

describe('the editor', function () {
    beforeEach(function () {
        makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']]);
    });

    it('uploads a photograph straight into its colour', function () {
        $page = productDialogOpenColours();
        productDialogShown($page, 'editProductModal');

        // The in-process server parses multipart bodies with mb_ltrim(), which
        // turns a JPEG's non-UTF-8 bytes into "?" under the default encoding.
        $encoding = mb_internal_encoding();
        mb_internal_encoding('8bit');
        try {
            productDialogPutPhoto($page, '#editProductModal [data-variant-block]', 'caixa.jpg');
            waitUntil($page, "document.querySelectorAll('#editProductModal [data-variant-block] .photo-slot.is-filled').length === 1");
        } finally {
            mb_internal_encoding($encoding);
        }

        $variant = $this->getJson('/api/products/')->json('products.0.variants.0');
        expect($variant['images'])->toHaveCount(1)
            ->and($variant['images'][0]['url'])->toEndWith('.jpg')
            ->and(productDialogJs($page, "document.querySelector('#edit-state').innerText"))->toContain('Tudo guardado');
    });

    // Adding a colour re-renders the dialog while it is up. Saving afterwards used
    // to wait for a "shown" event that never came, and the spinner never stopped.
    it('still closes on save after a colour was added in it', function () {
        $page = productDialogOpenColours(colours: false);
        // Fully up, as it is by the time a person reaches for the button. While
        // it is still sliding in, the shown event is yet to come and hides the bug.
        waitUntil($page, "document.getElementById('editProductModal').classList.contains('show') && !document.querySelector('.modal.fade:not(.show)[style*=\"display: block\"]')");
        $page->wait(0.5);

        $page->click('#editProductModal #edit-tabs [data-tab="variants"] .nav-link');
        $page->select('#editProductModal #variant-picker', 'Branco e Dourado');
        $page->click('#editProductModal #add-variant');
        waitUntil($page, "document.querySelectorAll('#editProductModal [data-variant-block]').length === 1");

        $page->click('#editProductModal #edit-tabs [data-bs-target="#edit-pane-details"]');
        $page->click('#editProductModal #edit-submit');
        waitUntil($page, "!document.getElementById('editProductModal').classList.contains('show')");

        $page->assertNoJavaScriptErrors();
    });
});

describe('a confirm raised from inside the editor', function () {
    // The editor steps aside for the question, so only one modal traps focus,
    // and comes back on its colours tab whatever the answer.
    beforeEach(function () {
        makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']]);
        $this->page = productDialogOpenColours();
        waitUntil($this->page, "document.getElementById('editProductModal').classList.contains('show')");
        $this->page->click('#editProductModal [data-remove-variant]');
        productDialogShown($this->page, 'deleteProductModal');
    });

    it('can be answered from the keyboard', function () {
        // SweetAlert over the editor lost every Tab to the editor's focus trap.
        expect(productDialogJs($this->page, 'document.activeElement.textContent.trim()'))->toBe('Cancelar');
        $this->page->keys(':focus', 'Tab');
        expect(productDialogJs($this->page, 'document.activeElement.textContent.trim()'))->toBe('Tirar');

        $this->page->keys(':focus', 'Enter');
        productDialogShown($this->page, 'editProductModal');
        waitUntil($this->page, "document.querySelectorAll('#editProductModal [data-variant-block]').length === 0");

        expect($this->getJson('/api/products/')->json('products.0.variants'))->toBe([])
            ->and(productDialogActiveTab($this->page))->toBe('variants');
    });

    it('takes nothing off on Escape and returns to the colours', function () {
        $this->page->keys(':focus', 'Escape');
        productDialogShown($this->page, 'editProductModal');

        expect($this->getJson('/api/products/')->json('products.0.variants'))->toHaveCount(1)
            ->and(productDialogActiveTab($this->page))->toBe('variants');
    });
});

describe('a colour change keeps the editor', function () {
    beforeEach(function () {
        makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']]);
    });

    it('keeps what is typed in the details and puts focus on the new colour\'s photographs', function () {
        $page = productDialogOpenColours(colours: false);
        waitUntil($page, "document.getElementById('editProductModal').classList.contains('show')");
        $page->click('#editProductModal #edit-tabs [data-bs-target="#edit-pane-details"]');
        $page->fill('#editProductModal #pf-description', 'Ainda por guardar');

        $page->click('#editProductModal #edit-tabs [data-tab="variants"] .nav-link');
        $page->select('#editProductModal #variant-picker', 'Branco e Dourado');
        $page->click('#editProductModal #add-variant');
        waitUntil($page, "document.querySelectorAll('#editProductModal [data-variant-block]').length === 1");

        expect($page->value('#editProductModal #pf-description'))->toBe('Ainda por guardar')
            ->and(productDialogJs($page, "document.activeElement.matches('[data-variant-photos] input[type=\"file\"]')"))->toBeTrue()
            ->and(trim($page->text('#editProductModal [data-variant-count]')))->toBe('1');
    });
});

it('runs a busy button\'s work once, however often Enter or Space reach it', function () {
    // aria-busy only stops the mouse (pointer-events); the keyboard still clicks.
    $page = productDialogVisit();

    $runs = $page->script(<<<'JS'
        async () => {
            const { submitting } = await import('/static/js/core/modal.js');
            const button = document.createElement('button');
            let runs = 0;
            const slow = () => new Promise((done) => setTimeout(() => { runs++; done(); }, 100));
            await Promise.all([submitting(button, slow), submitting(button, slow), submitting(button, slow)]);
            return runs;
        }
        JS);

    expect($runs)->toBe(1);
});

it('says why a save failed: a piece by that name exists', function () {
    makeProduct('Caixa Redonda');
    $page = productDialogVisit();
    productDialogToColourStep($page);
    $page->click('#newProductModal [data-step-next]');

    waitUntil($page, "document.querySelector('#toasts')?.innerText.includes('Já existe uma peça com esse nome.')");
});

// One request saves the whole piece, sizes included: a dropped connection can no
// longer leave the details saved and the sizes not.
it('saves the sizes with the rest of the piece, in one request', function () {
    $sizes = sizes();
    $page = productDialogOpenColours(colours: false);
    waitUntil($page, "document.getElementById('editProductModal').classList.contains('show')");
    $page->click('#editProductModal #edit-tabs [data-bs-target="#edit-pane-details"]');

    $page->check("#editProductModal #pf-sizes input[value=\"{$sizes['Médio']['id']}\"]");
    $page->click('#editProductModal #edit-submit');
    waitUntil($page, "!document.getElementById('editProductModal').classList.contains('show')");

    expect($this->getJson('/api/products/')->json('products.0.sizes.*.name'))->toBe(['Médio'])
        ->and(productDialogJs($page, "performance.getEntriesByType('resource').filter((e) => /\\/products\\/\\d+\\/sizes/.test(e.name)).length"))->toBe(0);
});
