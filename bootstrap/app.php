<?php

use App\Http\Middleware\AuthenticateApi;
use App\Http\Middleware\EndRevokedSession;
use App\Http\Middleware\RedirectToCanonicalDomain;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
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
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api', 'api/*'));

        // A malformed body is the caller's mistake: 400 rather than Laravel's 422.
        $exceptions->render(fn (ValidationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Input payload validation failed', 'errors' => $e->errors()], 400)
            : null);

        // The unique indexes on names answer "already taken". The tables'
        // utf8mb4_unicode_ci collation ignores case, accents and trailing
        // spaces, so "caixa", "Cáixa" and "Caixa " are all taken once "Caixa"
        // exists: two lookups the owners could not tell apart in a list.
        // A conflict, not a server error, nor a fault worth a stack trace.
        $exceptions->dontReport(UniqueConstraintViolationException::class);
        $exceptions->render(fn (UniqueConstraintViolationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'That is already taken.'], 409)
            : null);

        // A RESTRICT foreign key refusing a delete: the controllers check first,
        // so this is only the row put into use between that check and the delete.
        $exceptions->render(fn (QueryException $e, Request $request) => $request->is('api/*') && ($e->errorInfo[1] ?? null) === 1451
            ? response()->json(['message' => 'Something still uses this. Remove it from there first.'], 409)
            : null);

        // "Product #9 not found", or, for a route model binding scoped to the
        // record before it, "Variant #4 does not belong to product #9".
        $notFound = function (ModelNotFoundException $missing, Request $request): string {
            $labels = ['Color' => 'Colour', 'ColorSet' => 'Colour set', 'ProductType' => 'Product type',
                'ProductImage' => 'Image', 'ProductVariant' => 'Variant', 'EventPhoto' => 'Photo'];
            $label = fn (string $model) => $labels[class_basename($model)] ?? class_basename($model);
            $what = $label($missing->getModel()).' #'.($missing->getIds()[0] ?? '');
            $parent = collect($request->route()?->parameters())->first(fn ($value) => $value instanceof Model);

            return $parent
                ? "{$what} does not belong to ".strtolower($label($parent::class))." #{$parent->getKey()}"
                : "{$what} not found";
        };

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($notFound) {
            if (! $request->is('api', 'api/*')) {
                return null;
            }
            $missing = $e->getPrevious();
            $message = match ($e->getStatusCode()) {
                404 => $missing instanceof ModelNotFoundException ? $notFound($missing, $request) : 'Resource not found',
                405 => 'The method is not allowed for the requested URL.',
                default => $e->getMessage() ?: 'Error',
            };

            return response()->json(['message' => $message], $e->getStatusCode(), $e->getHeaders());
        });
    })->create();
