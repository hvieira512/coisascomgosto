<?php

describe('listing', function () {
    beforeEach(fn () => signIn());

    it('lists only the signed-in owner at first', function () {
        $body = $this->getJson('/api/users/')->json();

        expect(array_column($body['users'], 'username'))->toBe(['tokenuser'])
            ->and($body['pagination']['total'])->toBe(1);
    });

    it('lists registered users', function () {
        makeUser('alice');
        makeUser('bob');

        $body = $this->getJson('/api/users/')->json();
        expect(array_column($body['users'], 'username'))->toContain('alice')
            ->and($body['pagination']['total'])->toBe(3);
    });

    it('pages', function () {
        foreach (['alice', 'bob', 'carol'] as $name) {
            makeUser($name);
        }

        $body = $this->getJson('/api/users/?page=2&limit=2')->json();
        expect($body['users'])->toHaveCount(2)
            ->and($body['pagination']['page'])->toBe(2);
    });

    // One case shows the list pages through Paginates; PaginationTest has the rest.
    it('refuses nonsense paging with 400', function () {
        $this->getJson('/api/users/?limit=0')->assertStatus(400);
    });
});

describe('reading one', function () {
    beforeEach(fn () => signIn());

    it('returns it', function () {
        $user = makeUser('alice', email: 'alice@example.com');

        $this->getJson("/api/users/{$user->id}")->assertOk()
            ->assertJsonPath('username', 'alice')
            ->assertJsonPath('email', 'alice@example.com');
    });

    // One kind of account: everyone who can sign in can do everything. And no
    // password: every payload that carries an account, the list, login and
    // auth/me included, goes through UserResource.
    it('carries no role and no password', function () {
        $alice = makeUser('alice');

        expect(array_keys($this->getJson("/api/users/{$alice->id}")->json()))
            ->toEqualCanonicalizing(['id', 'username', 'email', 'created_at']);
    });
});
