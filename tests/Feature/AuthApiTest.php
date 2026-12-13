<?php

use App\Http\Controllers\Api\AuthController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

function authLogin(string $username = 'alice', ?string $password = 'Passw0rd!')
{
    return test()->postJson('/api/auth/login', array_filter(['username' => $username, 'password' => $password], fn ($v) => $v !== null));
}

// Every account can rewrite the whole catalogue, so none is made from the open
// web: the API used to register anyone who asked.
describe('making an account', function () {
    it('is not something the API offers', function () {
        $this->postJson('/api/auth/register', ['username' => 'eve', 'email' => 'eve@example.com', 'password' => 'pw'])
            ->assertClientError();

        expect(User::where('username', 'eve')->exists())->toBeFalse();
    });

    it('is done from the console, with a hashed password', function () {
        $this->artisan('app:create-user', ['username' => 'alice'])
            ->expectsQuestion('E-mail (used for the account only; nothing is sent)', 'alice@example.com')
            ->expectsQuestion('Password', 'Passw0rd!2026')
            ->expectsQuestion('Repeat the password', 'Passw0rd!2026')
            ->expectsOutput('Account created: alice')
            ->assertSuccessful();

        $user = User::firstWhere('username', 'alice');
        expect($user->email)->toBe('alice@example.com')
            ->and(Hash::check('Passw0rd!2026', $user->password))->toBeTrue();
        authLogin(password: 'Passw0rd!2026')->assertOk();
    });

    it('refuses what the console is given wrong', function (string $username, string $email, string $password, string $repeat) {
        makeUser('taken', email: 'taken@example.com');

        $this->artisan('app:create-user', ['username' => $username])
            ->expectsQuestion('E-mail (used for the account only; nothing is sent)', $email)
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Repeat the password', $repeat)
            ->assertFailed();

        expect(User::count())->toBe(1);
    })->with([
        'passwords that differ' => ['bea', 'bea@example.com', 'Passw0rd!2026', 'outra'],
        'an empty password' => ['bea', 'bea@example.com', '', ''],
        // Eleven characters: the account can rewrite the whole catalogue.
        'a short password' => ['bea', 'bea@example.com', 'Passw0rd!26', 'Passw0rd!26'],
        'an invalid e-mail' => ['bea', 'no@tld', 'Passw0rd!2026', 'Passw0rd!2026'],
        'a taken username' => ['taken', 'bea@example.com', 'Passw0rd!2026', 'Passw0rd!2026'],
        'a taken e-mail' => ['bea', 'taken@example.com', 'Passw0rd!2026', 'Passw0rd!2026'],
        'a username too long' => [str_repeat('b', 81), 'bea@example.com', 'Passw0rd!2026', 'Passw0rd!2026'],
    ]);
});

describe('signing in', function () {
    it('returns the user for valid credentials', function () {
        makeUser('alice');

        authLogin()->assertOk()->assertJsonPath('user.username', 'alice');
    });

    it('never returns the password', function () {
        makeUser('alice');

        $body = authLogin()->json();
        expect($body)->not->toHaveKey('password')
            ->and($body['user'])->not->toHaveKey('password');
    });

    it('answers 401 for a wrong password', function () {
        makeUser('alice');

        authLogin(password: 'wrong')->assertUnauthorized();
    });

    it('answers 404 for an unknown username', function () {
        authLogin('nobody', 'pw')->assertNotFound();
    });

    it('still answers 400 for a missing username', function () {
        $this->postJson('/api/auth/login', ['password' => 'pw'])->assertStatus(400);
    });

    it('signs the browser in', function () {
        $alice = makeUser('alice');

        authLogin();

        expect(Auth::id())->toBe($alice->id);
    });
});

// The login page asks for the username first and the password on a second
// screen, and picks which screen from the status code.
describe('asking whether an account exists', function () {
    it('answers 401 for a known username', function () {
        makeUser('alice');

        authLogin(password: null)->assertUnauthorized();
    });

    it('answers 404 for an unknown username', function () {
        authLogin('nobody', null)->assertNotFound();
    });

    // Hashing on every visit to the login page is a way to make the server do
    // something expensive for free.
    it('never reaches the stored hash', function () {
        makeUser('alice');
        Hash::shouldReceive('check')->never();

        authLogin(password: null)->assertUnauthorized();
    });

    // Otherwise opening the login page six times would lock the owners out.
    it('is not counted as a failed attempt', function () {
        makeUser('alice');
        foreach (range(1, AuthController::FAILURES_ALLOWED + 2) as $_) {
            authLogin(password: null);
        }

        authLogin()->assertOk();
    });
});

describe('guessing is counted', function () {
    beforeEach(fn () => makeUser('alice'));

    it('refuses the attempt after the allowance', function () {
        foreach (range(1, AuthController::FAILURES_ALLOWED) as $_) {
            authLogin(password: 'wrong')->assertUnauthorized();
        }

        expect(authLogin(password: 'wrong')->assertStatus(429)->json('message'))->toContain('failed attempts');
    });

    it('still lets the right password in before the limit', function () {
        foreach (range(1, AuthController::FAILURES_ALLOWED - 1) as $_) {
            authLogin(password: 'wrong');
        }

        authLogin()->assertOk();
    });

    // The attacker's next guess could be the right one.
    it('holds the lockout even against the right password', function () {
        foreach (range(1, AuthController::FAILURES_ALLOWED) as $_) {
            authLogin(password: 'wrong');
        }

        authLogin()->assertStatus(429);
    });

    it('clears the record on signing in', function () {
        foreach (range(1, AuthController::FAILURES_ALLOWED - 1) as $_) {
            authLogin(password: 'wrong');
        }
        authLogin();

        foreach (range(1, AuthController::FAILURES_ALLOWED) as $_) {
            authLogin(password: 'wrong')->assertUnauthorized();
        }
    });

    it('counts per username', function () {
        makeUser('bob');
        foreach (range(1, AuthController::FAILURES_ALLOWED + 1) as $_) {
            authLogin(password: 'wrong');
        }

        authLogin('bob')->assertOk();
    });

    it('lets failures age out of the window', function () {
        foreach (range(1, AuthController::FAILURES_ALLOWED) as $_) {
            authLogin(password: 'wrong');
        }
        authLogin(password: 'wrong')->assertStatus(429);

        $this->travel(AuthController::WINDOW_SECONDS + 1)->seconds();

        authLogin()->assertOk();
    });

    // Counting refusals would let someone who keeps knocking keep the owners
    // locked out for as long as they care to.
    it('does not extend the lockout on a refusal', function () {
        foreach (range(1, AuthController::FAILURES_ALLOWED + 5) as $_) {
            authLogin(password: 'wrong');
        }

        expect(RateLimiter::attempts('login:alice|127.0.0.1'))->toBe(AuthController::FAILURES_ALLOWED);
    });

    it('counts an unknown username too', function () {
        foreach (range(1, AuthController::FAILURES_ALLOWED) as $_) {
            authLogin('ghost', 'x')->assertNotFound();
        }

        authLogin('ghost', 'x')->assertStatus(429);
    });

    // A stranger guessing at the owners' username must not lock the owners out.
    it('holds the lockout against the address that earned it', function () {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);
        foreach (range(1, AuthController::FAILURES_ALLOWED) as $_) {
            authLogin(password: 'wrong');
        }
        authLogin()->assertStatus(429);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        authLogin()->assertOk();
    });
});

// The per-address lockout alone let a guesser with many addresses go on forever.
describe('guessing from many addresses', function () {
    beforeEach(function () {
        makeUser('alice');
        foreach (range(1, AuthController::ACCOUNT_FAILURES_BEFORE_SLOWDOWN) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$i}"]);
            authLogin(password: 'wrong')->assertUnauthorized();
        }
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.1']);
    });

    it('slows the username to one try a minute', function () {
        authLogin(password: 'wrong')->assertUnauthorized();

        authLogin()->assertStatus(429);

        $this->travel(AuthController::SLOWDOWN_SECONDS + 1)->seconds();
        authLogin()->assertOk();
    });

    it('counts every spelling the database reads as the same username', function () {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.2']);
        authLogin('Álice ', 'wrong')->assertUnauthorized();

        authLogin('ALICE')->assertStatus(429);
    });

    it('never locks the owner out for good', function () {
        $this->travel(AuthController::SLOWDOWN_SECONDS + 1)->seconds();

        authLogin()->assertOk();
    });
});

// The lockout counts wrong passwords, so asking which usernames exist was free.
describe('asking too often', function () {
    it('refuses the thirty-first question from one address in a minute', function () {
        foreach (range(1, 30) as $_) {
            authLogin('ghost', null)->assertNotFound();
        }

        authLogin('ghost', null)->assertStatus(429);
    });
});

describe('signing out', function () {
    it('clears the session', function () {
        makeUser('alice');
        authLogin();

        $this->postJson('/api/auth/logout')->assertOk();

        $this->assertGuest();
    });

    it('is not an error without a session', function () {
        $this->postJson('/api/auth/logout')->assertOk()->assertJsonPath('message', 'No user logged in');
    });
});

describe('a stored password', function () {
    it('is hashed whatever code writes it', function () {
        $bea = User::create(['username' => 'bea', 'email' => 'bea@example.com', 'password' => 'Passw0rd!']);

        expect($bea->refresh()->password)->toStartWith('$2y$');
        authLogin('bea')->assertOk();
    });

    it('refuses a hash made some other way', function () {
        expect(fn () => User::create(['username' => 'bea', 'email' => 'bea@example.com', 'password' => password_hash('x', PASSWORD_ARGON2ID)]))
            ->toThrow(RuntimeException::class);
    });
});
