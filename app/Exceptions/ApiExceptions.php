<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * How the API answers when something goes wrong: always `{message}` as JSON,
 * with `errors` added for a failed validation. Registered by bootstrap/app.php.
 *
 * A controller refuses with abort($status, $message): the message is what the
 * caller reads. A 404 without one, or one for a record that does not exist, is
 * worded here.
 */
class ApiExceptions
{
    // Class names as the owners say them, in "Colour #4 not found".
    private const LABELS = ['Color' => 'Colour', 'ColorSet' => 'Colour set', 'ProductType' => 'Product type',
        'ProductImage' => 'Image', 'ProductVariant' => 'Variant', 'EventPhoto' => 'Photo'];

    public function __invoke(Exceptions $exceptions): void
    {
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

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api', 'api/*')) {
                return null;
            }
            // No route matched: the router's own wording names the path, so it is replaced.
            $unrouted = $request->route() === null;
            $missing = $e->getPrevious();
            $message = match (true) {
                $missing instanceof ModelNotFoundException => $this->notFound($missing, $request),
                $e->getStatusCode() === 405 => 'The method is not allowed for the requested URL.',
                $e->getStatusCode() === 404 && ($unrouted || $e->getMessage() === '') => 'Resource not found',
                default => $e->getMessage() ?: 'Error',
            };

            return response()->json(['message' => $message], $e->getStatusCode(), $e->getHeaders());
        });
    }

    /**
     * "Product #9 not found", or, for a route model binding scoped to the
     * record before it, "Variant #4 does not belong to product #9".
     */
    private function notFound(ModelNotFoundException $missing, Request $request): string
    {
        $label = fn (string $model) => self::LABELS[class_basename($model)] ?? class_basename($model);
        $what = $label($missing->getModel()).' #'.($missing->getIds()[0] ?? '');
        $parent = collect($request->route()?->parameters())->first(fn ($value) => $value instanceof Model);

        return $parent
            ? "{$what} does not belong to ".strtolower($label($parent::class))." #{$parent->getKey()}"
            : "{$what} not found";
    }
}
