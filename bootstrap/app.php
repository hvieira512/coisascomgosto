<?php

use App\Exceptions\ApiExceptions;
use App\Http\Middleware\AuthenticateApi;
use App\Http\Middleware\EndRevokedSession;
use App\Http\Middleware\RedirectToCanonicalDomain;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Stored as sent: an empty description stays "", and a password with a
        // space at either end keeps it.
        $middleware->remove([ConvertEmptyStringsToNull::class, TrimStrings::class]);

        $middleware->prepend(RedirectToCanonicalDomain::class);

        $middleware->redirectUsersTo('/dashboard/home');

        $middleware->alias(['auth.api' => AuthenticateApi::class]);
        // Signed in before a record is looked up, so a stranger cannot tell a missing id from a guarded one.
        $middleware->prependToPriorityList(SubstituteBindings::class, AuthenticateApi::class);
        $middleware->appendToGroup('web', EndRevokedSession::class);

        // The API reads the session, because the dashboard's own fetch() calls
        // authenticate with its cookie. No CSRF token: AuthenticateApi demands
        // X-Requested-With on a session write instead, which a cross-site form
        // cannot send.
        $middleware->group('api', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            EndRevokedSession::class,
            SubstituteBindings::class,
        ]);
    })
    ->withExceptions(new ApiExceptions)
    ->create();
