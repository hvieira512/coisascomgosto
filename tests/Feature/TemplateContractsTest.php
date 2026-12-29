<?php

/*
 * What the templates promise beyond the element ids, which the browser tests
 * already query and would fail on.
 */

function templateContractsMain(string $html): string
{
    expect(preg_match('#<main[^>]*>(.*?)</main>#s', $html, $match))->toBe(1);

    return $match[1];
}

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
