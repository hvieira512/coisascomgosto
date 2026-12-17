<?php

use App\Models\Event;
use App\Models\EventPhoto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Every write needs a bearer token or the dashboard's session; reads of the
// catalogue stay public.

/** The writes anyone may make without an account. */
const PUBLIC_WRITES = ['api/auth/login', 'api/auth/logout', 'api/auth/refresh', 'api/storefront-events'];

// Walks the routes the app actually has, so a write added without the guard
// fails here instead of shipping public. Every id is a row that exists, so a
// write that forgot the guard cannot hide behind a 404.
it('refuses every write to an anonymous caller with 401', function () {
    signIn();
    $product = makeProduct();
    $variant = makeVariant($product);
    $event = Event::create(['name' => 'Feira', 'starts_on' => '2025-08-12']);
    $ids = [
        'product' => $product['id'],
        'variant' => $variant['id'],
        'image' => attachPhoto($product['id'], $variant['id'])['id'],
        'product_type' => $product['type']['id'],
        'color_set' => $variant['color_set']['id'],
        'color' => makeColor()['id'],
        'material' => makeMaterial()['id'],
        'collection' => makeCollection()['id'],
        'size' => sizes()['Pequeno']['id'],
        'event' => $event->id,
        'photo' => EventPhoto::create(['event_id' => $event->id, 'url' => '/x.jpg'])->id,
    ];
    Auth::forgetGuards();
    $this->flushHeaders();

    $writes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/') && ! in_array($route->uri(), PUBLIC_WRITES))
        ->flatMap(fn ($route) => array_map(fn ($method) => [$method, $route->uri()], array_diff($route->methods(), ['GET', 'HEAD'])));

    expect($writes->count())->toBeGreaterThan(30);
    foreach ($writes as [$method, $uri]) {
        $path = preg_replace_callback('/\{(\w+)\}/', fn ($param) => $ids[$param[1]] ?? throw new LogicException("No id for {{$param[1]}} in {$uri}"), $uri);

        expect($this->json($method, "/{$path}")->status())->toBe(401, "{$method} /{$uri}");
    }
});

// The storefront is anonymous, so every list stays readable.
it('keeps reads public', function (string $path) {
    $this->getJson($path)->assertOk();
})->with([
    '/api/products/', '/api/materials/', '/api/colors/', '/api/collections/',
    '/api/product-types/', '/api/color-sets/', '/api/sizes/', '/api/events/',
]);

it('writes nothing without a token', function () {
    $this->postJson('/api/materials/', ['name' => 'Intruso']);

    expect($this->getJson('/api/materials/')->json('materials.*.name'))->not->toContain('Intruso');
});
