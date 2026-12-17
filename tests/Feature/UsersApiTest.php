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
    // password, in any payload that carries an account, not only this one.
    it('carries no role and no password', function () {
        $alice = makeUser('alice');

        $accounts = [
            $this->getJson("/api/users/{$alice->id}")->json(),
            $this->getJson('/api/users/')->json('users.0'),
            $this->getJson('/api/auth/me')->json(),
            $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'Passw0rd!'])->json('user'),
        ];
        foreach ($accounts as $account) {
            expect(array_keys($account))->toEqualCanonicalizing(['id', 'username', 'email', 'created_at']);
        }
    });
});
