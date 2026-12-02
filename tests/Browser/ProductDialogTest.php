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

/** Pest's Webpage has no mouse or position-aware click; the Playwright page it wraps does. */
function productDialogRaw(Webpage $page): Page
{
    return (fn () => $this->page)->call($page);
}

/**
 * Poll a JS expression in the page until it is truthy. Pest's assertions read
 * once and never wait, and these dialogs animate for up to 300ms.
 */
function productDialogWaitFor(Webpage $page, string $condition): Webpage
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

function productDialogJs(Webpage $page, string $expression): mixed
{
    return $page->script("() => {$expression}");
}

function productDialogVisible(Webpage $page, string $selector): bool
{
    return productDialogRaw($page)->unstrict(fn (Page $raw) => $raw->locator($selector)->isVisible());
}

function productDialogCount(Webpage $page, string $selector): int
{
    return productDialogRaw($page)->unstrict(fn (Page $raw) => $raw->locator($selector)->count());
}

function productDialogVisit(): Webpage
{
    $page = visit('/dashboard/products')->resize(1280, 900);
    productDialogWaitFor($page, "visible('#new-product')");

    return $page;
}

/** Bootstrap moves focus in only when the 300ms slide ends; clicking a moving footer once advanced twice. */
function productDialogShown(Webpage $page, string $id): Webpage
{
    return productDialogWaitFor($page, "document.getElementById('{$id}').contains(document.activeElement)");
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
    productDialogWaitFor($page, "[...document.querySelectorAll('#newProductModal [name=\"type_id\"] option')].some(o => o.textContent.trim() === 'Caixa')");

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

    return productDialogWaitFor($page, "document.querySelector('#newProductModal [data-step-label]').textContent.includes('Passo {$toStep} de 2')");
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

    return productDialogWaitFor($page, "visible('#editProductModal')");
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

function productDialogFilled(Webpage $page, string $scope): int
{
    return productDialogCount($page, "{$scope} >> .photo-slot.is-filled");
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
    it('opens on the first step with no way back', function () {
        $page = productDialogVisit();
        productDialogOpenWizard($page);

        expect(productDialogStepLabel($page))->toContain('Passo 1 de 2')
            ->and($page->attribute('#newProductModal [data-step-progress]', 'aria-valuenow'))->toBe('1')
            // Real visibility, not the attribute: a class rule's display once outranked [hidden].
            ->and(productDialogVisible($page, '#newProductModal [data-step-back]'))->toBeFalse()
            ->and(productDialogNextLabel($page))->toBe('Continuar');
        $page->assertNoJavaScriptErrors();
    });

    it('keeps the first step\'s required fields', function () {
        $page = productDialogVisit();
        productDialogOpenWizard($page);

        $page->click('#newProductModal [data-step-next]');
        productDialogWaitFor($page, "document.querySelector('#toasts')?.innerText.includes('nome é obrigatório')");
        expect(productDialogStepLabel($page))->toContain('Passo 1 de 2');

        $page->fill('#newProductModal [name="name"]', 'Caixa Redonda');
        $page->click('#newProductModal [data-step-next]');
        productDialogWaitFor($page, "document.querySelector('#toasts')?.innerText.includes('tipo é obrigatório')");
        expect(productDialogStepLabel($page))->toContain('Passo 1 de 2');
    });

    // What is required comes first and alone; the rest is asked once the piece exists.
    it('asks only for the name and the type first', function () {
        $page = productDialogVisit();
        productDialogOpenWizard($page);

        expect(productDialogCount($page, '#newProductModal [name="description"]'))->toBe(0)
            ->and(productDialogCount($page, '#newProductModal #pf-materials'))->toBe(0)
            ->and(productDialogCount($page, '#newProductModal #pf-sizes'))->toBe(0)
            ->and(productDialogCount($page, '#newProductModal .photo-slot'))->toBe(0)
            ->and(trim($page->text('#newProductModal-title')))->toBe('Nova peça');
    });

    it('lands the error in front of the dialog, not behind it', function () {
        // elementFromPoint is what catches it: the toast is present and styled
        // either way, the question is what a person sees at those coordinates.
        $page = productDialogVisit();
        productDialogOpenWizard($page);
        productDialogSelectType($page);
        $page->click('#newProductModal [data-step-next]');
        productDialogWaitFor($page, "visible('#toasts .toast.show')");

        $onTop = productDialogJs($page, <<<'JS'
            (() => {
                const toast = document.querySelector('#toasts .toast');
                const box = toast.getBoundingClientRect();
                const hit = document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2);
                const layer = (el) => Number(getComputedStyle(el).zIndex) || 0;
                return {
                    covered: !toast.contains(hit),
                    toastLayer: layer(document.querySelector('#toasts')),
                    modalLayer: layer(document.querySelector('.modal.show')),
                };
            })()
            JS);

        expect($onTop['covered'])->toBeFalse('the message is painting behind the dialog')
            ->and($onTop['toastLayer'])->toBeGreaterThan($onTop['modalLayer']);
    });

    it('swaps which group is on screen when advancing', function () {
        $page = productDialogVisit();
        productDialogOpenWizard($page);
        productDialogFillIdentity($page);
        productDialogNext($page, 2);

        expect($page->attribute('#newProductModal [data-step-progress]', 'aria-valuenow'))->toBe('2')
            ->and(productDialogVisible($page, '#newProductModal [name="name"]'))->toBeFalse()
            ->and(productDialogVisible($page, '#newProductModal [data-step="variants"]'))->toBeTrue()
            ->and(productDialogVisible($page, '#newProductModal [data-step-back]'))->toBeTrue()
            ->and(productDialogNextLabel($page))->toBe('Criar peça');
    });

    it('asks the second question in its title, about the piece named', function () {
        $page = productDialogVisit();
        productDialogOpenWizard($page);
        productDialogFillIdentity($page);
        productDialogNext($page, 2);

        expect(trim($page->text('#newProductModal-title')))->toBe('Em que cores se faz?')
            ->and(trim($page->text('#newProductModal [data-step-summary]')))->toBe('Caixa Redonda · Caixa');

        $page->click('#newProductModal [data-step-back]');
        expect(trim($page->text('#newProductModal-title')))->toBe('Nova peça');
    });

    it('keeps every answer going back', function () {
        // The groups stay in the DOM precisely so this holds.
        $page = productDialogVisit();
        productDialogOpenWizard($page);
        productDialogFillIdentity($page);
        productDialogNext($page, 2);

        $page->click('#newProductModal [data-step-back]');
        $page->assertValue('#newProductModal [name="name"]', 'Caixa Redonda');

        productDialogNext($page, 2);
        $page->assertValue('#newProductModal [name="name"]', 'Caixa Redonda');
    });

    it('writes nothing until the last step', function () {
        // A piece is on the storefront the moment its row exists, with no draft flag.
        expect(productDialogTotal())->toBe(0);

        $page = productDialogVisit();
        productDialogOpenWizard($page);
        productDialogFillIdentity($page);
        productDialogNext($page, 2);
        expect(productDialogTotal())->toBe(0, 'reaching the last step must not create it');

        $page->keys(':focus', 'Escape');
        productDialogWaitFor($page, "!visible('#newProductModal')");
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

        // No colours chosen, so nothing waits for a photograph: the details are next.
        expect(productDialogActiveTab($page))->toBe('details')
            ->and(productDialogVisible($page, '#editProductModal [name="description"]'))->toBeTrue();
        $page->assertNoJavaScriptErrors();
    });

    it('shows both groups at once when editing', function () {
        $page = productDialogVisit();
        productDialogOpenWizard($page);
        productDialogFillIdentity($page);
        productDialogToTheEnd($page);

        expect(productDialogVisible($page, '#editProductModal [name="name"]'))->toBeTrue()
            ->and(productDialogVisible($page, '#editProductModal [name="description"]'))->toBeTrue()
            ->and(productDialogCount($page, '#editProductModal [data-step-label]'))->toBe(0);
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

    it('offers every colour set on the second step, as toggles', function () {
        $page = productDialogVisit();
        productDialogToColourStep($page);

        expect(productDialogCount($page, '#newProductModal .variant-choice'))->toBe(2)
            ->and(productDialogCount($page, '#newProductModal .variant-choice[aria-pressed="false"]'))->toBe(2)
            ->and(productDialogNextLabel($page))->toBe('Criar peça');
        $page->assertNoJavaScriptErrors();
    });

    it('allows choosing none', function () {
        $page = productDialogVisit();
        productDialogToColourStep($page);
        productDialogFinish($page);

        expect($this->getJson('/api/products/')->json('products.0.variants'))->toBe([]);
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

    it('lets a chip be unchosen', function () {
        $page = productDialogVisit();
        productDialogToColourStep($page);

        $page->click(productDialogChip('Branco e Dourado'));
        $page->assertAttribute(productDialogChip('Branco e Dourado'), 'aria-pressed', 'true');
        $page->click(productDialogChip('Branco e Dourado'));
        $page->assertAttribute(productDialogChip('Branco e Dourado'), 'aria-pressed', 'false');

        productDialogFinish($page);
        expect($this->getJson('/api/products/')->json('products.0.variants'))->toBe([]);
    });

    it('writes nothing for a chosen colour before the last button', function () {
        $page = productDialogVisit();
        productDialogToColourStep($page);
        $page->click('#newProductModal .variant-choice >> nth=0');
        expect(productDialogTotal())->toBe(0, 'picking a colour created the piece');

        $page->keys(':focus', 'Escape');
        productDialogWaitFor($page, "!visible('#newProductModal')");
        expect(productDialogTotal())->toBe(0);
    });

    it('rings the chosen pill without resizing it', function () {
        // The badge brings its own background; an inset shadow would paint beneath it.
        $page = productDialogVisit();
        productDialogToColourStep($page);

        $measure = "(() => { const el = document.querySelector('#newProductModal .variant-choice'); const s = getComputedStyle(el); const b = el.getBoundingClientRect(); return { h: Math.round(b.height), shadow: s.boxShadow, border: s.borderTopWidth, color: s.borderTopColor }; })()";
        $before = productDialogJs($page, $measure);
        $page->click('#newProductModal .variant-choice >> nth=0');
        $after = productDialogJs($page, $measure);

        expect($after['shadow'])->toBe('none')
            ->and($after['border'])->toBe('2px')
            ->and($after['color'])->not->toBe($before['color'])
            ->and($after['h'])->toBe($before['h'], 'choosing a colour resized the chip');
    });
});

describe('the editor says how it saves', function () {
    beforeEach(function () {
        makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']]);
    });

    // Colours and photographs save the moment they change, so that tab has no
    // Guardar — it says the work is saved and offers to be done.
    it('shows the save state and Concluído on the colours tab, Guardar on the details', function () {
        $page = productDialogOpenColours();

        expect(productDialogVisible($page, '#editProductModal #edit-state'))->toBeTrue()
            ->and(productDialogJs($page, "document.querySelector('#edit-state').innerText"))->toContain('Tudo guardado')
            ->and(productDialogVisible($page, '#editProductModal #edit-submit'))->toBeFalse();

        $page->click('#editProductModal #edit-tabs [data-tab="details"] .nav-link');
        productDialogWaitFor($page, "visible('#edit-submit')");
        expect(productDialogVisible($page, '#editProductModal #edit-state'))->toBeFalse()
            ->and(productDialogVisible($page, '#editProductModal #edit-delete'))->toBeTrue();
    });

    it('closes on Concluído', function () {
        $page = productDialogOpenColours();
        productDialogShown($page, 'editProductModal');

        $page->click('#editProductModal .modal-footer [data-for="variants"][data-bs-dismiss]');
        productDialogWaitFor($page, "!document.getElementById('editProductModal').classList.contains('show')");
    });

    it('names the colour set a button takes off', function () {
        $page = productDialogOpenColours();

        expect(trim($page->text('#editProductModal [data-remove-variant]')))->toBe('Tirar Branco e Dourado');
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
            productDialogWaitFor($page, "document.querySelectorAll('#editProductModal [data-variant-block] .photo-slot.is-filled').length === 1");
        } finally {
            mb_internal_encoding($encoding);
        }

        $variant = $this->getJson('/api/products/')->json('products.0.variants.0');
        expect($variant['images'])->toHaveCount(1)
            ->and($variant['images'][0]['url'])->toEndWith('.jpg')
            ->and(productDialogJs($page, "document.querySelector('#edit-state').innerText"))->toContain('Tudo guardado');
    });

    it('offers Apagar from the details, through the delete dialog', function () {
        $page = productDialogOpenColours(colours: false);
        productDialogShown($page, 'editProductModal');

        $page->click('#editProductModal #edit-delete');
        productDialogShown($page, 'deleteProductModal');
        $page->assertSeeIn('#deleteProductModal', 'Apagar esta peça?');
    });
});

describe('the photo picker', function () {
    // Driven through the editor's colour tray, where it uploads at once.
    beforeEach(function () {
        makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']]);
        $this->page = productDialogOpenColours();
    });

    it('invites all three ways in', function () {
        // One input covers choose and shoot (accept, capture); the slot takes drops.
        $tray = '#editProductModal [data-variant-block]';
        expect(productDialogCount($this->page, "{$tray} >> .photo-slot use[href$='#camera']"))->toBe(1)
            ->and($this->page->attribute("{$tray} >> .photo-slot input[type=\"file\"]", 'capture'))->toBe('environment')
            ->and($this->page->attribute("{$tray} >> .photo-slot input[type=\"file\"]", 'accept'))->toContain('image/jpeg');
        $this->page->assertNoJavaScriptErrors();
    });

    it('hides the input but keeps it reachable by keyboard', function () {
        // display: none would take it out of the tab order.
        $state = productDialogJs($this->page, "(() => { const s = getComputedStyle(document.querySelector('#editProductModal .photo-slot input[type=\"file\"]')); return { display: s.display, opacity: s.opacity }; })()");

        expect($state['display'])->not->toBe('none')
            ->and($state['opacity'])->toBe('0');
    });

    it('draws 120px tiles', function () {
        $box = productDialogJs($this->page, "(() => { const b = document.querySelector('#editProductModal .photo-slot').getBoundingClientRect(); return [Math.round(b.width), Math.round(b.height)]; })()");

        expect($box)->toBe([120, 120]);
    });

    it('says so when dragged over', function () {
        $this->page->script(<<<'JS'
            () => {
                const slot = document.querySelector('#editProductModal .photo-slot');
                const event = new DragEvent('dragover', { bubbles: true, cancelable: true });
                Object.defineProperty(event, 'dataTransfer', { value: new DataTransfer() });
                slot.dispatchEvent(event);
            }
            JS);

        $this->page->assertAttributeContains('#editProductModal .photo-slot', 'class', 'is-over');
    });

    it('refuses a file that is not an image before any upload', function () {
        $notes = sys_get_temp_dir().'/notas.txt';
        file_put_contents($notes, 'nada');

        $this->page->attach('#editProductModal .photo-slot input[type="file"]', $notes);
        productDialogWaitFor($this->page, "document.querySelector('#toasts')?.innerText.includes('não é uma imagem')");

        expect($this->getJson('/api/products/')->json('products.0.variants.0.images'))->toBe([]);
    });

    it('refuses a file over five megabytes', function () {
        $heavy = sys_get_temp_dir().'/grande.jpg';
        file_put_contents($heavy, "\xff\xd8\xff\xe0".str_repeat('0', 5 * 1024 * 1024));

        $this->page->attach('#editProductModal .photo-slot input[type="file"]', $heavy);
        productDialogWaitFor($this->page, "document.querySelector('#toasts')?.innerText.includes('MB')");

        expect($this->getJson('/api/products/')->json('products.0.variants.0.images'))->toBe([]);
    });
});

describe('colours and photographs are one panel', function () {
    // A photograph belongs to a colour, so a separate photographs tab was the same fact twice.
    beforeEach(function () {
        makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']]);
    });

    it('has no photographs tab', function () {
        $page = productDialogOpenColours();

        $tabs = productDialogJs($page, "[...document.querySelectorAll('#editProductModal #edit-tabs [data-tab]')].map(li => li.dataset.tab)");
        expect($tabs)->toBe(['details', 'variants'])
            ->and(productDialogCount($page, '#editProductModal [data-panel="images"]'))->toBe(0);
        $page->assertNoJavaScriptErrors();
    });

    it('gives each colour its own photographs', function () {
        // One tray per colour, in the row that names it.
        $page = productDialogOpenColours();

        expect(productDialogCount($page, '#editProductModal [data-variant-block]'))->toBe(1)
            ->and(productDialogCount($page, '#editProductModal [data-variant-block] .photo-slot'))->toBeGreaterThanOrEqual(1)
            ->and(productDialogCount($page, '#editProductModal [data-variant-block] [data-remove-variant]'))->toBe(1);
    });

    it('says what to do for a piece with no colours', function () {
        $page = productDialogOpenColours(colours: false);
        $panel = '#editProductModal [data-panel="variants"]';

        expect(productDialogCount($page, "{$panel} [data-variant-block]"))->toBe(0)
            ->and(productDialogCount($page, "{$panel} .photo-slot"))->toBe(0, 'nowhere to put a photograph until there is a colour')
            ->and(productDialogJs($page, "document.querySelector('{$panel}').innerText"))->toContain('Ainda sem cores');
    });

    // Adding a colour re-renders the dialog while it is up. Saving afterwards used
    // to wait for a "shown" event that never came, and the spinner never stopped.
    it('still closes on save after a colour was added in it', function () {
        $page = productDialogOpenColours(colours: false);
        // Fully up, as it is by the time a person reaches for the button. While
        // it is still sliding in, the shown event is yet to come and hides the bug.
        productDialogWaitFor($page, "document.getElementById('editProductModal').classList.contains('show') && !document.querySelector('.modal.fade:not(.show)[style*=\"display: block\"]')");
        $page->wait(0.5);

        $page->click('#editProductModal #edit-tabs [data-tab="variants"] .nav-link');
        $page->select('#editProductModal #variant-picker', 'Branco e Dourado');
        $page->click('#editProductModal #add-variant');
        productDialogWaitFor($page, "document.querySelectorAll('#editProductModal [data-variant-block]').length === 1");

        $page->click('#editProductModal #edit-tabs [data-bs-target="#edit-pane-details"]');
        $page->click('#editProductModal #edit-submit');
        productDialogWaitFor($page, "!document.getElementById('editProductModal').classList.contains('show')");

        $page->assertNoJavaScriptErrors();
    });

    // Every save remounted the filter bar, appending each type and collection
    // again, until the Tipo menu listed every family several times over.
    it('keeps one filter option per type after saving', function () {
        $page = productDialogOpenColours(colours: false);
        productDialogWaitFor($page, "document.getElementById('editProductModal').classList.contains('show')");

        $page->click('#editProductModal #edit-tabs [data-bs-target="#edit-pane-details"]');
        $page->click('#editProductModal #edit-submit');
        productDialogWaitFor($page, "!document.getElementById('editProductModal').classList.contains('show')");

        $values = productDialogJs($page, "[...document.querySelectorAll('#filter-type option')].map(o => o.value)");
        expect($values)->toBe(array_values(array_unique($values)));
    });

    it('refuses to upload a photograph with no colour', function () {
        // Belt as well as braces: the function behind the panel will not do it either.
        $page = productDialogOpenColours();

        $refusal = $page->script(<<<'JS'
            async () => {
                const module = await import('/static/js/dashboard/products/images.js');
                try {
                    await module.uploadImage(1, { file: new File(['x'], 'a.jpg') });
                    return null;
                } catch (error) {
                    return error.message;
                }
            }
            JS);

        expect($refusal)->not->toBeNull()->toContain('cor');
    });
});

describe('a confirm raised from inside the editor', function () {
    // The editor steps aside for the question, so only one modal traps focus,
    // and comes back on its colours tab whatever the answer.
    beforeEach(function () {
        makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']]);
        $this->page = productDialogOpenColours();
        productDialogWaitFor($this->page, "document.getElementById('editProductModal').classList.contains('show')");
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
        productDialogWaitFor($this->page, "document.querySelectorAll('#editProductModal [data-variant-block]').length === 0");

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
        productDialogWaitFor($page, "document.getElementById('editProductModal').classList.contains('show')");
        $page->click('#editProductModal #edit-tabs [data-bs-target="#edit-pane-details"]');
        $page->fill('#editProductModal #pf-description', 'Ainda por guardar');

        $page->click('#editProductModal #edit-tabs [data-tab="variants"] .nav-link');
        $page->select('#editProductModal #variant-picker', 'Branco e Dourado');
        $page->click('#editProductModal #add-variant');
        productDialogWaitFor($page, "document.querySelectorAll('#editProductModal [data-variant-block]').length === 1");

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

describe('the owner hears why a save failed', function () {
    it('says a piece by that name exists', function () {
        makeProduct('Caixa Redonda');
        $page = productDialogVisit();
        productDialogToColourStep($page);
        $page->click('#newProductModal [data-step-next]');

        productDialogWaitFor($page, "document.querySelector('#toasts')?.innerText.includes('Já existe uma peça com esse nome.')");
    });

    it('gives the server\'s reason for a photograph it refuses', function () {
        // A .gif passes the browser's image/* check; only the server knows it can't keep it.
        makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']]);
        $page = productDialogOpenColours();
        productDialogShown($page, 'editProductModal');

        $encoding = mb_internal_encoding();
        mb_internal_encoding('8bit');
        try {
            productDialogPutPhoto($page, '#editProductModal [data-variant-block]', 'caixa.gif');
            productDialogWaitFor($page, "document.querySelector('#toasts')?.innerText.includes('Formato não suportado')");
        } finally {
            mb_internal_encoding($encoding);
        }
    });
});

it('keeps the filters in the address, so a reload keeps them', function () {
    $type = makeProductType('Moldura');
    makeProduct('Caixa Redonda');
    $page = productDialogVisit();

    $page->select('#filter-type', 'Moldura');
    $page->select('#filter-photos', 'none');
    productDialogWaitFor($page, "location.search.includes('fotos=none')");
    expect(productDialogJs($page, 'location.search'))->toBe("?tipo={$type['id']}&fotos=none");

    $page->script('() => location.reload()');
    productDialogWaitFor($page, "document.getElementById('filter-photos').value === 'none'");
    expect($page->value('#filter-type'))->toBe((string) $type['id']);

    $page->click('#filter-clear');
    expect(productDialogJs($page, 'location.search'))->toBe('');
});

// One request saves the whole piece, sizes included: a dropped connection can no
// longer leave the details saved and the sizes not.
it('saves the sizes with the rest of the piece, in one request', function () {
    $sizes = sizes();
    $page = productDialogOpenColours(colours: false);
    productDialogWaitFor($page, "document.getElementById('editProductModal').classList.contains('show')");
    $page->click('#editProductModal #edit-tabs [data-bs-target="#edit-pane-details"]');

    $page->check("#editProductModal #pf-sizes input[value=\"{$sizes['Médio']['id']}\"]");
    $page->click('#editProductModal #edit-submit');
    productDialogWaitFor($page, "!document.getElementById('editProductModal').classList.contains('show')");

    expect($this->getJson('/api/products/')->json('products.0.sizes.*.name'))->toBe(['Médio'])
        ->and(productDialogJs($page, "performance.getEntriesByType('resource').filter((e) => /\\/products\\/\\d+\\/sizes/.test(e.name)).length"))->toBe(0);
});
