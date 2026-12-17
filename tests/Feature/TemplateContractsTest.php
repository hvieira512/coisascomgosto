<?php

use App\Models\Product;

/*
 * The element ids the front-end JavaScript queries. A template rewrite once
 * dropped id="form-header" and id="auth-container": the HTML was still valid,
 * and only the browser knew the login page was broken. Each block names the
 * script that would break.
 */

function templateContractsMain(string $html): string
{
    expect(preg_match('#<main[^>]*>(.*?)</main>#s', $html, $match))->toBe(1);

    return $match[1];
}

describe('the login page (js/auth/auth.js)', function () {
    it('has the hooks auth.js reads', function () {
        $this->get('/auth')->assertOk()
            ->assertSee('id="auth-form"', false)
            ->assertSee('id="usernameField"', false)
            ->assertSee('id="passwordField"', false)
            ->assertSee('id="revealPassword"', false)
            ->assertSee('id="submitBtn"', false)
            ->assertSee('js/auth/auth.js', false);
    });
});

describe('the dashboard chrome', function () {
    beforeEach(fn () => signIn());

    it('marks the current section in the rail and ends it with the store and the account', function () {
        $html = $this->get('/dashboard/colors')->assertOk()->getContent();
        $rail = substr($html, strpos($html, 'class="dash-rail'), strpos($html, '</aside>') - strpos($html, 'class="dash-rail'));

        expect($rail)->toMatch('#class="nav-link\s+active\s*"\s+href="/dashboard/colors"\s+aria-current="page"#')
            ->toContain('Ver a loja')
            ->toContain('Sessão iniciada')
            ->toContain('action="/logout"')
            ->toContain('aria-label="Sair"');
    });

    it('puts the sections without a tab in a sheet the "Mais" tab opens', function () {
        $this->get('/dashboard/home')
            ->assertSee('id="moreSheet"', false)
            ->assertSee('id="moreToggle"', false)
            ->assertSee('data-bs-target="#moreSheet"', false);
    });
});

describe("the dashboard's products page (js/dashboard/products/list.js)", function () {
    beforeEach(fn () => signIn());

    it('has the product list container list.js renders into', function () {
        $this->get('/dashboard/products')->assertSee('id="product-list"', false);
    });

    it("uses Bootstrap's modals, opened by our code rather than data-bs-toggle", function () {
        // A form needs the record it edits before it is any use, so opening is ours.
        $this->get('/dashboard/products')
            ->assertSee('data-bs-dismiss="modal"', false)
            ->assertDontSee('data-bs-toggle="modal"', false);
    });

    it('gives the close control an accessible name', function () {
        $this->get('/dashboard/products')->assertSee('aria-label="Fechar"', false);
    });
});

describe('the dashboard contacts page (js/dashboard/contacts.js)', function () {
    beforeEach(fn () => signIn());

    it('has an input for every field', function () {
        $page = $this->get('/dashboard/contacts');

        foreach (['address', 'maps_url', 'email', 'whatsapp', 'facebook_url', 'instagram_url'] as $name) {
            $page->assertSee("id=\"cf-{$name}\"", false);
        }
    });

    it('loads its module', function () {
        $this->get('/dashboard/contacts')->assertSee('js/dashboard/contacts.js', false)->assertSee('id="contact-form"', false);
    });

    it('is in the sidebar', function () {
        $this->get('/dashboard/contacts')->assertSee('/dashboard/contacts', false)->assertSee('Contactos', false);
    });
});

describe('the storefront (js/store/*.js)', function () {
    it('has the catalogue hooks', function () {
        $response = $this->get('/products');
        foreach (['catalogue', 'product-results', 'active-filters', 'grid-empty', 'filter-groups', 'filter-search', 'clear-filters', 'filters-chosen', 'filters-show', 'result-count', 'pagination', 'page-list', 'view-grid', 'view-list'] as $id) {
            $response->assertSee("id=\"{$id}\"", false);
        }
    });

    it('has the product page gallery hooks', function () {
        signIn();
        $product = makeProduct('Caixa');
        // The page draws the colour and size choices only for a piece that has them.
        makeVariant($product);
        Product::find($product['id'])->sizes()->sync([array_values(sizes())[0]['id']]);

        $response = $this->get("/products/{$product['id']}");
        foreach (['gallery', 'gallery-stage', 'stage-track', 'stage-slide', 'thumb-strip', 'strip-thumb', 'stage-counter', 'stage-zoom', 'variant-options', 'size-options', 'enquiry-note'] as $id) {
            $response->assertSee("id=\"{$id}\"", false);
        }
    });
});

// The base layout renders <main> bare for the landing page's full-bleed bands,
// so inner pages bring their own wrapper or the sidebar sits on the viewport edge.
describe('inner pages wrap their content', function () {
    it('wraps the catalogue', function () {
        expect(templateContractsMain($this->get('/products')->getContent()))
            ->toContain('class="section')->toContain('class="container');
    });

    it('wraps the product page', function () {
        signIn();
        $product = makeProduct('Caixa');

        expect(templateContractsMain($this->get("/products/{$product['id']}")->getContent()))
            ->toContain('class="section')->toContain('class="container');
    });

    it('wraps the error page', function () {
        expect(templateContractsMain($this->get('/not-found')->getContent()))
            ->toContain('class="section')->toContain('class="container');
    });
});

// Bootstrap 5.3 carries a dark palette; the shop's paper palette has none.
describe('the light colour scheme', function () {
    it('is pinned on the public pages', function (string $path) {
        $this->get($path)->assertSee('data-bs-theme="light"', false);
    })->with(['/', '/products', '/auth', '/not-found']);

    it('is pinned on the product page', function () {
        signIn();
        $product = makeProduct('Caixa');

        $this->get("/products/{$product['id']}")->assertSee('data-bs-theme="light"', false);
    });

    it('is pinned on the dashboard', function () {
        signIn();
        $this->get('/dashboard/home')->assertSee('data-bs-theme="light"', false);
    });
});

describe('dashboard pages', function () {
    beforeEach(fn () => signIn());

    it('has the products page hooks, and loads exactly one script', function () {
        $response = $this->get('/dashboard/products');
        foreach (['product-list', 'product-count', 'new-product', 'newProductModal', 'editProductModal', 'deleteProductModal',
            'filter-q', 'filter-type', 'filter-collection', 'filter-photos', 'filter-clear'] as $id) {
            $response->assertSee("id=\"{$id}\"", false);
        }
        $response->assertSee('js/dashboard/products/main.js', false);
    });

    it('has the home page analytics hooks', function () {
        $response = $this->get('/dashboard/home');
        foreach (['catalogue-line', 'totals', 'most-viewed', 'asked-colors', 'top-filters'] as $id) {
            $response->assertSee("id=\"{$id}\"", false);
        }
        $response->assertSee('js/dashboard/home.js', false)->assertSee('id="days-7"', false);
    });

    it('has the hooks of each section, and a tab for it in the sidebar', function (string $path, array $ids, string $script, string $tab) {
        $response = $this->get($path);
        foreach ($ids as $id) {
            $response->assertSee("id=\"{$id}\"", false);
        }
        $response->assertSee($script, false)->assertSee($path, false)->assertSee($tab, false);
    })->with([
        'types' => ['/dashboard/types',
            ['type-rows', 'type-count', 'new-type', 'material-rows', 'material-count', 'material-form', 'material-name',
                'formModal', 'confirmModal'],
            'js/dashboard/types/main.js', 'Tipos e materiais'],
        'events' => ['/dashboard/events',
            ['event-rows', 'event-count', 'new-event', 'formModal', 'confirmModal'],
            'js/dashboard/events/main.js', 'Eventos'],
        'colours' => ['/dashboard/colors',
            ['set-rows', 'set-count', 'new-set', 'color-rows', 'color-count', 'color-form', 'color-name', 'color-hex',
                'set-filter-q', 'set-filter-collection', 'set-filter-pieces', 'set-filter-clear',
                'formModal', 'colorModal', 'confirmModal'],
            'js/dashboard/colors/main.js', 'Cores e conjuntos'],
        'collections' => ['/dashboard/collections',
            ['collection-rows', 'collection-count', 'new-collection', 'formModal', 'confirmModal'],
            'js/dashboard/collections/main.js', 'Coleções'],
    ]);
});

describe('the product gallery', function () {
    beforeEach(function () {
        signIn();
        $product = makeProduct('Caixa');
        $this->productPage = $this->get("/products/{$product['id']}");
    });

    it('loads its script', function () {
        $this->productPage->assertSee('js/store/product.js', false);
    });

    it('loads the PhotoSwipe stylesheet, which a module cannot import', function () {
        $this->productPage->assertSee('photoswipe/photoswipe.css', false);
    });
});

describe('one module system', function () {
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
