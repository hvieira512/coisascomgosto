<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CollectionController;
use App\Http\Controllers\Api\ColorController;
use App\Http\Controllers\Api\ColorSetController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\EventPhotoController;
use App\Http\Controllers\Api\MaterialController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProductImageController;
use App\Http\Controllers\Api\ProductTypeController;
use App\Http\Controllers\Api\ProductVariantController;
use App\Http\Controllers\Api\SizeController;
use App\Http\Controllers\Api\StorefrontEventController;
use App\Http\Controllers\Api\UserController;
use App\Models\Collection;
use App\Models\ColorSet;
use App\Models\ProductType;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// Catalogue reads are public. Every write, and the reads of accounts, contacts,
// analytics and auth/me, need a bearer token or the dashboard's session — see
// AuthenticateApi.

// At most 18 digits, so an id past PHP's int is a 404, and MySQL never reads "1abc" as 1.
Route::patterns(array_fill_keys(
    ['product', 'product_type', 'material', 'collection', 'color', 'color_set', 'size', 'event', 'user', 'image', 'variant', 'photo'],
    '[0-9]{1,18}',
));

// These read with counts and borrowed photographs that only their own query can add.
Route::bind('collection', fn (string $id) => Collection::withDetail()->findOrFail($id));
Route::bind('color_set', fn (string $id) => ColorSet::withDetail()->findOrFail($id));
Route::bind('product_type', function (string $id) {
    $type = ProductType::withPieces()->findOrFail($id);
    ProductType::attachCovers([$type]);

    return $type;
});

// Not Route::apiResource: that would also route PATCH, and these PUTs replace
// the whole record.
$lookup = function (string $path, string $controller) {
    $item = "{$path}/{".str_replace('-', '_', Str::singular($path)).'}';
    Route::get($path, [$controller, 'index']);
    Route::get($item, [$controller, 'show']);

    Route::middleware('auth.api')->group(function () use ($path, $item, $controller) {
        Route::post($path, [$controller, 'store']);
        Route::put($item, [$controller, 'update']);
        Route::delete($item, [$controller, 'destroy']);
    });
};

$lookup('product-types', ProductTypeController::class);
$lookup('materials', MaterialController::class);
$lookup('collections', CollectionController::class);
$lookup('colors', ColorController::class);
$lookup('color-sets', ColorSetController::class);
$lookup('sizes', SizeController::class);
$lookup('events', EventController::class);

Route::get('products/facets', [ProductController::class, 'facets']);
$lookup('products', ProductController::class);

Route::get('collections/{collection}/color-sets', [CollectionController::class, 'colorSets']);
Route::get('products/{product}/variants', [ProductVariantController::class, 'index']);

Route::middleware('auth.api')->group(function () {
    Route::put('collections/{collection}/color-sets', [CollectionController::class, 'replaceColorSets']);
    Route::post('collections/{collection}/cover', [CollectionController::class, 'storeCover']);
    Route::delete('collections/{collection}/cover', [CollectionController::class, 'destroyCover']);

    Route::post('products/{product}/variants', [ProductVariantController::class, 'store']);
    Route::delete('products/{product}/variants/{variant}', [ProductVariantController::class, 'destroy'])->scopeBindings();

    Route::post('products/{product}/images/upload', [ProductImageController::class, 'upload']);
    Route::delete('products/{product}/images/{image}', [ProductImageController::class, 'destroy']);

    Route::post('events/{event}/photos', [EventPhotoController::class, 'upload']);
    Route::put('events/{event}/photos/order', [EventPhotoController::class, 'order']);
    Route::delete('events/{event}/photos/{photo}', [EventPhotoController::class, 'destroy'])->scopeBindings();

    Route::get('contacts', [ContactController::class, 'show']);
    Route::put('contacts', [ContactController::class, 'update']);

    Route::get('users', [UserController::class, 'index']);
    Route::get('users/{user}', [UserController::class, 'show']);

    Route::get('auth/me', [AuthController::class, 'me']);
    Route::get('analytics/overview', [AnalyticsController::class, 'overview']);
});

// The lockout counts wrong passwords only; this caps how fast one address can
// ask which usernames exist.
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:30,1');
Route::post('auth/refresh', [AuthController::class, 'refresh']);
Route::post('auth/logout', [AuthController::class, 'logout']);

Route::post('storefront-events', [StorefrontEventController::class, 'store'])->middleware('throttle:storefront-events');

Route::fallback(fn () => response()->json(['message' => 'Resource not found'], 404));
