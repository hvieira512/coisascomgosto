<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signing out bumps the account's token_version, and a session remembers the
 * version it signed in with. The session lives in the cookie itself, so without
 * this a copy of the cookie would outlive the sign-out.
 */
class EndRevokedSession
{
    public const KEY = 'token_version';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $request->session()->get(self::KEY) !== $user->token_version) {
            Auth::logout();
            $request->session()->invalidate();
        }

        return $next($request);
    }
}
