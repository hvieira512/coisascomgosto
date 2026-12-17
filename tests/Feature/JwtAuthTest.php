<?php

use App\Support\Jwt;
use Firebase\JWT\JWT as FirebaseJwt;
use Firebase\JWT\Key;

/*
 * The bearer-token half of authentication: bearerTokens() drops the session
 * login also gives, so only the token is tested. The session half is in
 * SessionAuthTest, login itself in AuthApiTest.
 */

function jwtBearer(string $token): array
{
    return ['Authorization' => "Bearer {$token}"];
}

describe('issuing tokens', function () {
    it('returns an access and a refresh token on login', function () {
        $body = bearerTokens();

        expect($body['access_token'])->not->toBeEmpty()
            ->and($body['refresh_token'])->not->toBeEmpty()
            ->and($body['access_token'])->not->toBe($body['refresh_token']);
    });

    it('also returns the user', function () {
        $body = bearerTokens();

        expect($body['user']['username'])->toBe('apiclient');
    });

    it("gives the dashboard's own login the session alone", function () {
        makeUser('alice');

        $body = $this->withHeader('X-Requested-With', 'fetch')
            ->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'Passw0rd!'])->assertOk()->json();

        expect($body)->not->toHaveKey('access_token')->not->toHaveKey('refresh_token')
            ->and($body['user']['username'])->toBe('alice');
        $this->getJson('/api/auth/me')->assertOk();
    });

    it('still gives tokens to a client that sends XMLHttpRequest', function () {
        makeUser('alice');

        $body = $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'Passw0rd!'])->assertOk()->json();

        expect($body)->toHaveKey('access_token')->toHaveKey('refresh_token');
    });

    it('issues no token for a bad password', function () {
        makeUser('alice');

        $response = $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'wrong'])->assertUnauthorized();

        expect($response->json())->not->toHaveKey('access_token');
    });

    // So saying who acted needs no database round trip.
    it('carries the username claim and no is_admin', function () {
        $claims = (array) FirebaseJwt::decode(bearerTokens()['access_token'], new Key(config('jwt.secret'), 'HS256'));

        expect($claims['username'])->toBe('apiclient')
            ->and($claims)->not->toHaveKey('is_admin')
            ->and($claims['type'])->toBe('access')
            ->and($claims['sub'])->toBeString();
    });
});

describe('guards', function () {
    it('accepts a bearer token', function (string $path) {
        $pair = bearerTokens();

        $this->getJson(str_replace('{id}', $pair['user']['id'], $path), jwtBearer($pair['access_token']))->assertOk();
    })->with(GUARDED_READS);

    // With no X-Requested-With: curl and Swagger must not have to know about the header.
    it('lets a bearer token authorise a write', function () {
        $access = bearerTokens()['access_token'];

        $this->postJson('/api/materials/', ['name' => 'Cortiça'], jwtBearer($access))->assertCreated();
    });

    it('rejects a garbage token', function () {
        $this->getJson('/api/users/', jwtBearer('not-a-jwt'))->assertUnauthorized()->assertJsonStructure(['message']);
    });

    it('rejects a token without the Bearer prefix', function () {
        $access = bearerTokens()['access_token'];

        $this->getJson('/api/users/', ['Authorization' => $access])->assertUnauthorized();
    });
});

describe('refreshing', function () {
    it('mints a new access token from a refresh token', function () {
        $refresh = bearerTokens()['refresh_token'];

        expect($this->postJson('/api/auth/refresh', [], jwtBearer($refresh))->assertOk()->json('access_token'))->not->toBeEmpty();
    });

    it('mints an access token that works', function () {
        $refresh = bearerTokens()['refresh_token'];
        $fresh = $this->postJson('/api/auth/refresh', [], jwtBearer($refresh))->json('access_token');

        $this->getJson('/api/users/', jwtBearer($fresh))->assertOk();
    });

    it('refuses an access token', function () {
        $access = bearerTokens()['access_token'];

        $this->postJson('/api/auth/refresh', [], jwtBearer($access))->assertUnauthorized();
    });

    it('answers 401 without a token', function () {
        $this->postJson('/api/auth/refresh')->assertUnauthorized();
    });

    it('rejects an expired access token, then refreshes it', function () {
        $pair = bearerTokens();
        $claims = (array) Jwt::decode($pair['access_token'], 'access');
        $expired = FirebaseJwt::encode([...$claims, 'exp' => time() - 60], config('jwt.secret'), 'HS256');

        $this->getJson('/api/users/', jwtBearer($expired))->assertUnauthorized();

        $fresh = $this->postJson('/api/auth/refresh', [], jwtBearer($pair['refresh_token']))->json('access_token');
        $this->getJson('/api/users/', jwtBearer($fresh))->assertOk();
    });
});

describe('signing out', function () {
    it('revokes every token issued before, by the API with a bearer token', function (string $sentWith) {
        $pair = bearerTokens();

        $this->postJson('/api/auth/logout', [], jwtBearer($pair[$sentWith]))->assertJsonPath('message', 'Successfully logged out');

        $this->postJson('/api/auth/refresh', [], jwtBearer($pair['refresh_token']))->assertUnauthorized();
        $this->getJson('/api/users/', jwtBearer($pair['access_token']))->assertUnauthorized();
    })->with(['access_token', 'refresh_token']);

    it('revokes every token issued before, from the dashboard', function () {
        $pair = tokens();

        $this->post('/logout')->assertRedirect('/');

        $this->postJson('/api/auth/refresh', [], jwtBearer($pair['refresh_token']))->assertUnauthorized();
        $this->getJson('/api/users/', jwtBearer($pair['access_token']))->assertUnauthorized();
    });

    it('leaves tokens issued afterwards working', function () {
        $old = tokens();
        $this->postJson('/api/auth/logout')->assertOk();

        $new = $this->postJson('/api/auth/login', ['username' => 'apiclient', 'password' => 'Passw0rd!'])->json();
        auth()->logout();

        $this->postJson('/api/auth/refresh', [], jwtBearer($old['refresh_token']))->assertUnauthorized();
        $this->postJson('/api/auth/refresh', [], jwtBearer($new['refresh_token']))->assertOk();
        $this->getJson('/api/users/', jwtBearer($new['access_token']))->assertOk();
    });

    it('leaves other accounts signed in', function () {
        $alice = bearerTokens('alice');
        $bob = bearerTokens('bob');

        $this->postJson('/api/auth/logout', [], jwtBearer($alice['access_token']))->assertOk();

        $this->postJson('/api/auth/refresh', [], jwtBearer($bob['refresh_token']))->assertOk();
    });

    it('refuses a token that carries no version', function () {
        $claims = (array) Jwt::decode(bearerTokens()['refresh_token'], 'refresh');
        unset($claims['ver']);
        $unversioned = FirebaseJwt::encode($claims, config('jwt.secret'), 'HS256');

        $this->postJson('/api/auth/refresh', [], jwtBearer($unversioned))->assertUnauthorized();
    });
});

describe('me', function () {
    it('returns the token owner', function () {
        $access = bearerTokens()['access_token'];

        $this->getJson('/api/auth/me', jwtBearer($access))->assertJsonPath('username', 'apiclient');
    });
});
