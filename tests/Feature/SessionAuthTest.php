<?php

use App\Http\Middleware\EndRevokedSession;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
 * The session half of authentication. The dashboard's pages are rendered
 * server-side and cannot carry a token, so they and the API's guard accept the
 * session cookie. The token half is in JwtAuthTest.
 */

/** A signed-in client that sends no X-Requested-With: what a forged cross-site request looks like. */
function sessionForged(): User
{
    $user = makeUser('forged');
    test()->actingAs($user);
    session()->put(EndRevokedSession::KEY, $user->token_version);

    return $user;
}

function sessionDashboardPaths(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'dashboard.') && in_array('GET', $route->methods()))
        ->map(fn ($route) => '/'.$route->uri())
        ->sort()->values()->all();
}

describe('signing in', function () {
    it('populates the session', function () {
        $alice = makeUser('alice');

        $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'Passw0rd!']);

        $this->assertAuthenticatedAs($alice);
    });

    it('leaves the caller anonymous on a bad password', function () {
        makeUser('alice');

        $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'wrong'])->assertUnauthorized();

        $this->getJson('/api/auth/me')->assertUnauthorized();
    });

    // Forgetting the guard drops the user it holds, so only the session can say who is calling.
    it('carries across requests', function () {
        makeUser('alice');
        $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'Passw0rd!'])->assertOk();
        Auth::forgetGuards();

        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('username', 'alice');
    });

    it('authorises a write', function () {
        signIn();

        $this->postJson('/api/materials/', ['name' => 'Vidro'])->assertCreated();
    });
});

describe('guards', function () {
    it('answers 401 when signed out', function (string $path) {
        $this->getJson(str_replace('{id}', makeUser()->id, $path))->assertUnauthorized();
    })->with(GUARDED_READS);

    it('lets a signed-in caller through', function (string $path) {
        $user = signIn();

        $this->getJson(str_replace('{id}', $user->id, $path))->assertOk();
    })->with(GUARDED_READS);

    // A client holding both is not locked out by a stale token.
    it('lets a session win over a broken token', function () {
        signIn();

        $this->getJson('/api/auth/me', ['Authorization' => 'Bearer not-a-jwt'])->assertOk();
    });
});

// The cookie is a credential the browser attaches to any request to this
// origin, including one a third-party page made. X-Requested-With is what
// separates our own code from that page: a cross-site form cannot set a header,
// and a cross-site fetch() that sets one asks for a preflight nobody answers.
describe('cross-site writes cannot use the cookie', function () {
    it('refuses a JSON write without the header', function () {
        sessionForged();

        $response = $this->postJson('/api/materials/', ['name' => 'Latão'])->assertForbidden();

        expect($response->json('message'))->toContain('X-Requested-With');
    });

    // multipart/form-data needs no preflight, so a plain <form> on another site
    // could post to it.
    it('refuses the upload endpoint', function () {
        signIn();
        $product = makeProduct('Tigela');
        sessionForged();

        $this->withoutHeader('X-Requested-With')
            ->post("/api/products/{$product['id']}/images/upload", ['file' => photo('x.jpg')], ['Accept' => 'application/json'])
            ->assertForbidden();
    });

    it('refuses the collection cover', function () {
        signIn();
        $collection = makeCollection('Inverno');
        sessionForged();

        $this->withoutHeader('X-Requested-With')
            ->post("/api/collections/{$collection['id']}/cover", ['file' => photo('x.jpg')], ['Accept' => 'application/json'])
            ->assertForbidden();
    });

    // The API routes no PATCH, so these two are the rest of what a forged
    // request could reach.
    it('covers every unsafe method', function (string $method) {
        sessionForged();

        $this->json($method, '/api/materials/1', ['name' => 'x'])->assertForbidden();
    })->with(['PUT', 'DELETE']);

    // What makes the header proof: another site's fetch() may not send it.
    it('refuses the header to a cross-site preflight', function () {
        $response = $this->call('OPTIONS', '/api/materials/', server: [
            'HTTP_ORIGIN' => 'https://evil.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'x-requested-with, content-type',
        ]);

        expect(strtolower((string) $response->headers->get('Access-Control-Allow-Headers')))->not->toContain('x-requested-with')
            ->and($response->headers->get('Access-Control-Allow-Credentials'))->toBeNull();
    });

    // A cross-site GET cannot be read back, so refusing it would protect nothing.
    it('still lets reads through', function () {
        sessionForged();

        $this->getJson('/api/auth/me')->assertOk();
    });

    // The Authorize button sends a token, the browser sends the cookie too, and
    // Swagger's own fetch() sets no header of ours.
    it('still lets swagger write from a browser holding a session', function () {
        $access = bearerTokens()['access_token'];
        sessionForged();

        $this->postJson('/api/materials/', ['name' => 'Bronze'], ['Authorization' => "Bearer {$access}"])->assertCreated();
    });
});

describe('signing out', function () {
    it('empties the session', function () {
        signIn();

        $this->postJson('/api/auth/logout')->assertOk();

        $this->assertGuest();
    });

    it('refuses guarded reads afterwards', function () {
        signIn();
        $this->postJson('/api/auth/logout');

        $this->getJson('/api/auth/me')->assertUnauthorized();
    });

    // The session is the cookie itself, so a copy taken before the sign-out
    // would otherwise go on working.
    it('ends every other session of the account', function () {
        $user = signIn();

        $user->increment('token_version');

        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->get('/dashboard/home')->assertRedirect('/auth');
        $this->assertGuest();
    });

    it('is not an error when signed out', function () {
        $this->postJson('/api/auth/logout')->assertOk()->assertJsonPath('message', 'No user logged in');
    });

    // The dashboard's Sair is a form: a GET could be fired by an image tag on
    // any page the owner opens.
    it('signs the dashboard out by POST, and by nothing else', function () {
        signIn();

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->get('/logout')->assertMethodNotAllowed();
    });
});

describe('me', function () {
    it('returns the signed-in account', function () {
        signIn();

        $this->getJson('/api/auth/me')->assertJsonPath('username', 'tokenuser');
    });

    // A session can outlive the row it points at.
    it('rejects a stale session', function () {
        makeUser('ghost');
        $this->postJson('/api/auth/login', ['username' => 'ghost', 'password' => 'Passw0rd!'])->assertOk();
        User::where('username', 'ghost')->delete();
        Auth::forgetGuards();

        $this->getJson('/api/auth/me')->assertUnauthorized();
    });
});

// Walks the routes the app actually has, so a page added without the guard
// fails here instead of shipping public.
describe('the dashboard pages', function () {
    it('exist to be guarded', function () {
        expect(count(sessionDashboardPaths()))->toBeGreaterThanOrEqual(5);
    });

    it('send an anonymous visitor to the login', function () {
        foreach (sessionDashboardPaths() as $path) {
            $response = $this->get($path);
            expect($response->status())->toBe(302, $path)
                ->and($response->headers->get('Location'))->toContain('/auth');
        }
    });

    // /dashboard itself redirects to /dashboard/home, the one legitimate redirect.
    it('are served to a signed-in visitor', function () {
        signIn();

        foreach (sessionDashboardPaths() as $path) {
            $response = $this->get($path);
            expect($response->status())->toBeIn([200, 302], $path);
            if ($response->status() === 302) {
                expect($response->headers->get('Location'))->not->toContain('/auth');
            }
        }
    });
});
