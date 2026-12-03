<?php

namespace App\Providers;

use App\Http\Controllers\Api\StorefrontEventController;
use App\Models\Contact;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response as ApiResponse;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Console\Seeds\SeedCommand;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    // The value .env.example ships. It is public, so a deployment signing with
    // it could have its sessions and tokens forged.
    private const PLACEHOLDER_SECRETS = ['dev-jwt-secret-change-me-it-is-in-the-repository'];

    // MySQL's ER_NO_SUCH_TABLE.
    private const NO_SUCH_TABLE = 1146;

    public function register(): void
    {
        // The docs keep the addresses they had: /api/docs and /api/swagger.json.
        Scramble::ignoreDefaultRoutes();
    }

    public function boot(): void
    {
        Scramble::registerUiRoute('api/docs');
        Scramble::registerJsonSpecificationRoute('api/swagger.json');

        // A padlock on every operation behind AuthenticateApi, and on
        // /auth/refresh, which takes the refresh token in the same header.
        // The errors follow bootstrap/app.php: a failed validation is 400, not
        // Laravel's 422.
        Scramble::configure()
            ->routes(fn (Route $route) => str_starts_with($route->uri(), 'api/') && ! $route->isFallback
                && ! in_array($route->uri(), ['api/docs', 'api/swagger.json'], true))
            ->withDocumentTransformers(fn (OpenApi $openApi) => $openApi->secure(SecurityScheme::http('bearer', 'JWT')->as('Bearer')))
            ->withOperationTransformers(function (Operation $operation, RouteInfo $route) {
                // The only reference Scramble adds is its ValidationException response.
                $validated = collect($operation->responses)->filter(fn ($response) => $response instanceof Reference)
                    ->each(fn (Reference $response) => $response->resolve()->setCode(400))->isNotEmpty();
                if (! $validated && array_intersect(['POST', 'PUT'], $route->route->methods())) {
                    $operation->addResponse(ApiResponse::make(400)->setDescription('The input failed validation: `{message, errors: {field: [messages]}}`'));
                }
                if (str_contains($route->route->uri(), '{')) {
                    $operation->addResponse(ApiResponse::make(404)->setDescription('Nothing at this address: `{message}`'));
                }

                if (in_array('auth.api', $route->route->gatherMiddleware(), true)) {
                    $operation->addResponse(ApiResponse::make(401)->setDescription('Missing, malformed or expired access token, and no session'));
                    if (! in_array('GET', $route->route->methods(), true)) {
                        $operation->addResponse(ApiResponse::make(403)->setDescription('Session-authenticated write without the X-Requested-With header'));
                    }
                } elseif ($route->route->uri() !== 'api/auth/refresh') {
                    $operation->security = [];
                }
            });

        JsonResource::withoutWrapping();

        // Per address, which is used here and never stored. The throttle keys a
        // counter on the limiter's name and by() alone, so the day needs its own by().
        RateLimiter::for('storefront-events', fn (Request $request) => [
            Limit::perMinute(StorefrontEventController::PER_MINUTE)->by($request->ip()),
            Limit::perDay(StorefrontEventController::PER_DAY)->by("day:{$request->ip()}"),
        ]);

        // The shop's own details, for the footer, the enquiry buttons and the
        // legal pages.
        // The one failure swallowed is the table not existing yet, between a clone
        // and the first migration: the person setting the project up should see a
        // shop, not a stack trace. Anything else propagates — a shop quietly
        // serving no contact details is worse than an error that says so.
        // Once per request: the product page composes itself and the footer.
        View::composer(['store.components.footer', 'store.home', 'store.products', 'store.product', 'store.terms', 'store.privacy'], function ($view) {
            $view->with('contact', once(function () {
                try {
                    return Contact::shop() ?? new Contact;
                } catch (QueryException $error) {
                    if (($error->errorInfo[1] ?? null) !== self::NO_SUCH_TABLE) {
                        throw $error;
                    }

                    return new Contact;
                }
            }));
        });

        // migrate:fresh, migrate:reset, migrate:refresh and db:wipe drop the
        // accounts with everything else, and once that logged the owners out of
        // their own dashboard. The test suite rebuilds its own schema.
        DB::prohibitDestructiveCommands(! $this->app->runningUnitTests());
        // The seeder truncates the catalogue: on the live shop that is every piece gone.
        SeedCommand::prohibit($this->app->isProduction());

        // Loud rather than convenient: a deployment that serves normally with a
        // known key looks exactly like one that is safe. Not in the console, so
        // the image can be built and migrations run without the secret.
        if (! $this->app->runningInConsole()) {
            $secret = (string) config('jwt.secret');

            if (! config('app.debug') && in_array($secret, self::PLACEHOLDER_SECRETS, true)) {
                throw new RuntimeException('JWT_SECRET_KEY is still the development value from .env.example, so tokens would be signed with a public key. Set a real secret before serving with APP_DEBUG off.');
            }

            // HS256 wants a key at least as long as its hash; php-jwt refuses a
            // shorter one at the first sign-in, which would surface as a 500 there.
            if (strlen($secret) < 32) {
                throw new RuntimeException('JWT_SECRET_KEY must be at least 32 bytes. Generate one with: php -r "echo bin2hex(random_bytes(32));"');
            }
        }
    }
}
