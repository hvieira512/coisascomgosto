<?php

// /api/docs and the swagger.json it renders.

/** The swagger.json the docs page renders. */
function apiDocsSpec(): array
{
    return test()->getJson('/api/swagger.json')->assertOk()->json();
}

/** An operation inherits the document's security unless it states its own. */
function apiDocsIsGuarded(array $spec, array $operation): bool
{
    return ! empty($operation['security'] ?? $spec['security'] ?? []);
}

describe('the API docs', function () {
    it('are for the owners only', function () {
        $this->get('/api/docs')->assertUnauthorized();
        $this->getJson('/api/swagger.json')->assertUnauthorized();
    });

    it("pin the viewer's files by hash", function () {
        signIn();

        expect(substr_count($this->get('/api/docs')->assertOk()->getContent(), 'integrity="sha384-'))->toBe(2);
    });
});

describe('documented status codes', function () {
    beforeEach(fn () => signIn());

    it('documents the 401 of a guarded endpoint', function () {
        $responses = $this->getJson('/api/swagger.json')->json('paths./users.get.responses');

        expect($responses)->toHaveKey('401');
    });

    it('documents the 400 of a write and the 404 of an address with an id', function () {
        $paths = $this->getJson('/api/swagger.json')->json('paths');

        expect($paths['/products']['post']['responses'])->toHaveKey('400')->not->toHaveKey('422')
            ->and($paths['/products/{product}/images/upload']['post']['responses'])->toHaveKey('400')->not->toHaveKey('422')
            ->and($paths['/products/{product}']['get']['responses'])->toHaveKey('404');
    });

    it('lists no route that is not part of the API', function () {
        expect(array_keys($this->getJson('/api/swagger.json')->json('paths')))
            ->not->toContain('/docs', '/swagger.json', '/{fallbackPlaceholder}');
    });

    it('documents no 401 on a public endpoint', function () {
        $responses = $this->getJson('/api/swagger.json')->json('paths./products.get.responses');

        expect($responses)->not->toHaveKey('401');
    });
});

describe('the swagger document', function () {
    beforeEach(fn () => signIn());

    // This is what renders the Authorize button in /api/docs.
    it('publishes the bearer security scheme', function () {
        $spec = apiDocsSpec();

        expect($spec['components']['securitySchemes']['Bearer'])->toMatchArray(['type' => 'http', 'scheme' => 'bearer'])
            ->and($spec['security'])->toBe([['Bearer' => []]]);
    });

    it('puts the padlock on a guarded endpoint', function () {
        $spec = apiDocsSpec();

        expect(apiDocsIsGuarded($spec, $spec['paths']['/users']['get']))->toBeTrue();
    });

    it('leaves the padlock off a public endpoint', function () {
        $spec = apiDocsSpec();

        expect(apiDocsIsGuarded($spec, $spec['paths']['/products']['get']))->toBeFalse();
    });

    // Every write anyone may reach without an account: signing in and out, and a
    // shopper recording that they opened a piece. /auth/refresh is
    // absent on purpose: it takes the refresh token and wears the padlock. A new
    // public write has to be added here deliberately, which is the point.
    it('guards every write except the ones meant to be public', function () {
        $spec = apiDocsSpec();

        $public = [];
        foreach ($spec['paths'] as $path => $operations) {
            foreach (array_intersect_key($operations, array_flip(['post', 'put', 'patch', 'delete'])) as $verb => $operation) {
                if (! apiDocsIsGuarded($spec, $operation)) {
                    $public[] = strtoupper($verb)." {$path}";
                }
            }
        }

        expect($public)->toEqualCanonicalizing([
            'POST /auth/login', 'POST /auth/logout', 'POST /storefront-events',
        ]);
    });

    // No padlock: a shopper has no token.
    it('documents storefront-events as public, and its 429', function () {
        $post = $this->getJson('/api/swagger.json')->json('paths./storefront-events.post');

        expect($post['security'] ?? [])->toBe([])
            ->and($post['responses'])->toHaveKey('429');
    });
});
