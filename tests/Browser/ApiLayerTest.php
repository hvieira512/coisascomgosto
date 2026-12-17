<?php

use App\Http\Controllers\Api\ProductController;

/*
 * static/js/core/api.js, imported from the running app and driven with
 * window.fetch replaced, so these are the shipped functions answering an
 * envelope of our choosing.
 *
 * What is pinned down is the ceiling. The API caps `limit` at 100, so list()
 * walks every page.
 */

function apiLayerEnvelope(int $count, int $total, int $page = 1, int $limit = 100): array
{
    return [
        'products' => array_map(fn ($n) => ['id' => $n], range(0, $count - 1)),
        'pagination' => ['total' => $total, 'page' => $page, 'limit' => $limit, 'pages' => (int) ceil($total / $limit)],
    ];
}

/**
 * Answer every fetch with $envelope, then run $script as the body of an async
 * function with `api` in scope. Returns its value or the message of what it
 * threw — a thrown Error does not survive the trip out of the browser.
 */
function apiLayerRun(string $script, array $envelope): array
{
    // /auth is the page that needs no session.
    $page = visit('/auth');

    return $page->script(sprintf(<<<'JS'
        async () => {
            const envelope = %s;
            window.fetch = async () => new Response(JSON.stringify(envelope), {
                status: 200,
                headers: { "Content-Type": "application/json" },
            });
            const api = await import("/static/js/core/api.js");
            try {
                return { value: await new Function("api", `return (async () => { ${%s} })()`)(api) };
            } catch (error) {
                return { error: error.message };
            }
        }
        JS, json_encode($envelope), json_encode($script)));
}

// Page n answers ids 100(n-1)..; 250 records come back as three pages.
it('gathers every page into list', function () {
    $result = apiLayerRun(<<<'JS'
        window.fetch = async (url) => {
            const page = Number(new URL(url).searchParams.get("page"));
            const count = page < 3 ? 100 : 50;
            return new Response(JSON.stringify({
                products: Array.from({ length: count }, (_, i) => ({ id: (page - 1) * 100 + i })),
                pagination: { total: 250, page, limit: 100, pages: 3 },
            }));
        };
        const ids = (await api.list(api.API.products.list, 'products')).map((p) => p.id);
        return [ids.length, new Set(ids).size, ids.at(-1)];
        JS, []);

    expect($result)->toBe(['value' => [250, 250, 249]]);
});

describe('what must keep working', function () {
    it('passes a complete list through', function () {
        expect(apiLayerRun("return (await api.list(api.API.products.list, 'products')).length;", apiLayerEnvelope(14, 14)))
            ->toBe(['value' => 14]);
    });

    // The storefront grid pages nine at a time on purpose.
    it('hands back one page as asked', function () {
        $result = apiLayerRun(
            "return (await api.request('/api/products/', { params: { page: 2, limit: 9 } })).products.length;",
            apiLayerEnvelope(9, 40, 2, 9),
        );

        expect($result)->toBe(['value' => 9]);
    });

    // Single records, contacts, deletes: most of the API is not a list.
    it('leaves a reply with no envelope alone', function () {
        expect(apiLayerRun("return (await api.request('/api/products/1')).name;", ['id' => 1, 'name' => 'Caixa Redonda']))
            ->toBe(['value' => 'Caixa Redonda']);
    });
});

// list() asks for pages as large as the server allows, and no larger.
it('asks for a page the size of the API cap', function () {
    $result = apiLayerRun(<<<'JS'
        const limits = [];
        window.fetch = async (url) => {
            limits.push(Number(new URL(url).searchParams.get("limit")));
            return new Response(JSON.stringify({ products: [], pagination: { total: 0, page: 1, limit: 100, pages: 0 } }));
        };
        await api.list(api.API.products.list, 'products');
        return [...new Set(limits)];
        JS, []);

    expect($result)->toBe(['value' => [ProductController::MAX_LIMIT]]);
});
