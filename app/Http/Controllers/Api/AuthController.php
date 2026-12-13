<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateApi;
use App\Http\Middleware\EndRevokedSession;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Jwt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Signing in. Accounts are made with `php artisan app:create-user`, never
 * through the API: every account can rewrite the whole catalogue.
 *
 * Login answers with a token pair for API clients and also signs the browser in,
 * because the rendered dashboard pages cannot carry a token from localStorage;
 * the dashboard's own call gets the session alone.
 */
class AuthController extends Controller
{
    // Five wrong passwords for one username from one address inside fifteen
    // minutes: keyed on the username alone, a stranger could lock the owners out.
    public const FAILURES_ALLOWED = 5;

    public const WINDOW_SECONDS = 15 * 60;

    // Past this many wrong passwords for one username in an hour, from any
    // addresses, that username gets one try a minute: a guesser spread over
    // many addresses slows to a crawl. While one keeps knocking, a new sign-in
    // may wait too; sessions already open are untouched.
    public const ACCOUNT_FAILURES_BEFORE_SLOWDOWN = 20;

    public const SLOWDOWN_SECONDS = 60;

    /**
     * Exchange a username and password for a token pair.
     *
     * 404 and 401 mean different things on purpose: the login page asks for the
     * username first, and draws the password field on 401. That tells whoever
     * asks which names have accounts — two, the owners' own — and it is the
     * price of the two-step page. A username with no password is that first
     * question, and is not counted as a failed attempt.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $this->payload($request, [
            'username' => ['present', 'string'],
            'password' => ['sometimes', 'string'],
        ]);
        $username = $data['username'];
        $password = $data['password'] ?? '';
        // users.username compares as utf8mb4_unicode_ci, so "Alice", "álice" and
        // "alice " are one account: they must be one counter too.
        $counted = mb_strtolower(Str::ascii(rtrim($username, ' ')));
        $key = "login:{$counted}|{$request->ip()}";

        if (RateLimiter::tooManyAttempts($key, self::FAILURES_ALLOWED)) {
            $this->fail(429, 'Too many failed attempts for this username. Wait a few minutes and try again.');
        }

        $accountKey = "login-account:{$counted}";
        if ($password !== ''
            && RateLimiter::attempts($accountKey) >= self::ACCOUNT_FAILURES_BEFORE_SLOWDOWN
            && ! RateLimiter::attempt("login-slow:{$counted}", 1, fn () => true, self::SLOWDOWN_SECONDS)) {
            $this->fail(429, 'Too many failed attempts for this username. Wait a minute and try again.');
        }

        $user = User::where('username', $username)->first();
        if (! $user) {
            if ($password !== '') {
                RateLimiter::hit($key, self::WINDOW_SECONDS);
                RateLimiter::hit($accountKey, 60 * 60);
            }
            $this->fail(404, 'User invalid.');
        }

        if ($password === '') {
            $this->fail(401, 'This account exists. Send the password.');
        }

        // Refusals are not counted, or the window would never drain while
        // somebody kept knocking.
        if (! $user->checkPassword($password)) {
            RateLimiter::hit($key, self::WINDOW_SECONDS);
            RateLimiter::hit($accountKey, 60 * 60);
            $this->fail(401, 'Invalid login.');
        }

        RateLimiter::clear($key);
        RateLimiter::clear($accountKey);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(EndRevokedSession::KEY, $user->token_version);

        $body = ['user' => (new UserResource($user))->resolve()];
        // The dashboard's own fetch() runs on the session, so a token handed to
        // the browser would only be one more thing for an extension to read.
        // core/api.js sends "fetch"; axios and jQuery send XMLHttpRequest and want tokens.
        if ($request->header(AuthenticateApi::REQUIRED_HEADER) !== 'fetch') {
            $body = ['access_token' => Jwt::issue($user, 'access'), 'refresh_token' => Jwt::issue($user, 'refresh'), ...$body];
        }

        return response()->json($body);
    }

    /**
     * Send the REFRESH token in the Authorization header for a new access
     * token. The refresh token keeps its original expiry and is not reissued.
     */
    public function refresh(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        if ($token === null) {
            $this->fail(401, 'Missing Authorization Header');
        }

        $user = Jwt::user($token, 'refresh') ?? $this->fail(401, 'Invalid, expired or revoked refresh token');

        return response()->json([
            'access_token' => Jwt::issue($user, 'access'),
            'refresh_token' => null,
            'user' => (new UserResource($user))->resolve(),
        ]);
    }

    /** The account the caller is signed in as. */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * Ends the browser's session and revokes every access and refresh token
     * the account was issued until now, on every device. Send the session
     * cookie, or a valid access or refresh token in the Authorization header.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        $user = Auth::user() ?? ($token === null ? null : Jwt::user($token, 'access') ?? Jwt::user($token, 'refresh'));
        $user?->increment('token_version');
        $wasSignedIn = $user !== null;
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => $wasSignedIn ? 'Successfully logged out' : 'No user logged in']);
    }
}
