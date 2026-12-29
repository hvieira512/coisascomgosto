<?php

use App\Models\Product;

function templateContractsMain(string $html): string
{
    expect(preg_match('#<main[^>]*>(.*?)</main>#s', $html, $match))->toBe(1);

    return $match[1];
}

// The ids the front-end JavaScript queries. A template rewrite once dropped
// id="form-header" and id="auth-container": the HTML was still valid, and only
// the browser knew the login page was broken. Many of these pages have no
// browser test, so this is the only thing that notices.
it('keeps the element ids its script reads', function (string $path, array $ids) {
    signIn();
    $response = $this->get($path)->assertOk();
    foreach ($ids as $id) {
        $response->assertSee("id=\"{$id}\"", false);
    }
})->with([
    'catalogue' => ['/products', ['catalogue', 'product-results', 'active-filters', 'grid-empty', 'filter-groups', 'filter-search',
        'clear-filters', 'filters-chosen', 'filters-show', 'result-count', 'pagination', 'page-list', 'view-grid', 'view-list']],
    'home' => ['/dashboard/home', ['catalogue-line', 'totals', 'most-viewed', 'asked-colors', 'top-filters', 'days-7']],
    'products' => ['/dashboard/products', ['product-list', 'product-count', 'new-product', 'newProductModal', 'editProductModal',
        'deleteProductModal', 'filter-q', 'filter-type', 'filter-collection', 'filter-photos', 'filter-clear']],
    'types' => ['/dashboard/types', ['type-rows', 'type-count', 'new-type', 'material-rows', 'material-count', 'material-form',
        'material-name', 'formModal', 'confirmModal']],
    'events' => ['/dashboard/events', ['event-rows', 'event-count', 'new-event', 'formModal', 'confirmModal']],
    'colours' => ['/dashboard/colors', ['set-rows', 'set-count', 'new-set', 'color-rows', 'color-count', 'color-form', 'color-name',
        'color-hex', 'set-filter-q', 'set-filter-collection', 'set-filter-pieces', 'set-filter-clear', 'formModal', 'colorModal', 'confirmModal']],
    'collections' => ['/dashboard/collections', ['collection-rows', 'collection-count', 'new-collection', 'formModal', 'confirmModal']],
    'contacts' => ['/dashboard/contacts', ['contact-form']],
]);

it('keeps the login and product page ids their scripts read', function () {
    $response = $this->get('/auth')->assertOk();
    foreach (['auth-form', 'usernameField', 'passwordField', 'revealPassword', 'submitBtn'] as $id) {
        $response->assertSee("id=\"{$id}\"", false);
    }

    signIn();
    $product = makeProduct('Caixa');
    // The page draws the colour and size choices only for a piece that has them.
    makeVariant($product);
    Product::find($product['id'])->sizes()->sync([array_values(sizes())[0]['id']]);
    $response = $this->get("/products/{$product['id']}");
    foreach (['gallery', 'gallery-stage', 'stage-track', 'stage-slide', 'thumb-strip', 'strip-thumb', 'stage-counter', 'stage-zoom',
        'variant-options', 'size-options', 'enquiry-note'] as $id) {
        $response->assertSee("id=\"{$id}\"", false);
    }
});

it('marks the current section in the rail and ends it with the store and the account', function () {
    signIn();
    $html = $this->get('/dashboard/colors')->assertOk()->getContent();
    $rail = substr($html, strpos($html, 'class="dash-rail'), strpos($html, '</aside>') - strpos($html, 'class="dash-rail'));

    expect($rail)->toMatch('#class="nav-link\s+active\s*"\s+href="/dashboard/colors"\s+aria-current="page"#')
        ->toContain('Ver a loja')
        ->toContain('Sessão iniciada')
        ->toContain('action="/logout"')
        ->toContain('aria-label="Sair"');
});

it("uses Bootstrap's modals, opened by our code rather than data-bs-toggle", function () {
    signIn();
    // A form needs the record it edits before it is any use, so opening is ours.
    $this->get('/dashboard/products')
        ->assertSee('data-bs-dismiss="modal"', false)
        ->assertDontSee('data-bs-toggle="modal"', false);
});

// The base layout renders <main> bare for the landing page's full-bleed bands,
// so inner pages bring their own wrapper or the sidebar sits on the viewport edge.
it('wraps the content of inner pages', function () {
    signIn();
    $product = makeProduct('Caixa');

    foreach (['/products', "/products/{$product['id']}", '/not-found'] as $path) {
        expect(templateContractsMain($this->get($path)->getContent()))
            ->toContain('class="section')->toContain('class="container');
    }
});

// Bootstrap 5.3 carries a dark palette; the shop's paper palette has none.
it('pins the light colour scheme', function () {
    $this->get('/auth')->assertSee('data-bs-theme="light"', false);
    signIn();
    $product = makeProduct('Caixa');

    foreach (['/', '/products', "/products/{$product['id']}", '/not-found', '/dashboard/home'] as $path) {
        $this->get($path)->assertSee('data-bs-theme="light"', false);
    }
});

it('makes every script tag a module, bar Bootstrap', function () {
    // Bootstrap's bundle stays classic so its data-api is wired before any module runs.
    signIn();
    $product = makeProduct('Caixa');

    $pages = ['/', '/products', "/products/{$product['id']}", '/dashboard/home', '/dashboard/products', '/dashboard/types',
        '/dashboard/colors', '/dashboard/collections', '/dashboard/events', '/dashboard/contacts'];

    foreach ($pages as $page) {
        preg_match_all('/<script[^>]*src=[^>]*>/', $this->get($page)->assertOk()->getContent(), $tags);
        foreach ($tags[0] as $tag) {
            if (str_contains($tag, 'bootstrap')) {
                continue;
            }
            expect($tag)->toContain('type="module"');
        }
    }
});

// A stray "*/" inside a comment once swallowed the .section rule after it, and
// the stylesheet still served with a 200.
describe('the stylesheets parse', function () {
    it('closes every comment exactly once', function () {
        foreach (glob(base_path('public/static/css/*.css')) as $sheet) {
            $text = file_get_contents($sheet);
            expect(substr_count($text, '/*'))->toBe(substr_count($text, '*/'), $sheet);
        }
    });

    it('balances the braces', function () {
        foreach (glob(base_path('public/static/css/*.css')) as $sheet) {
            $text = preg_replace('#/\*.*?\*/#s', '', file_get_contents($sheet));
            expect(substr_count($text, '{'))->toBe(substr_count($text, '}'), $sheet);
        }
    });
});
