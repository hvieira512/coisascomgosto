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
use Illuminate\Support\Facades\Route;

// Catalogue reads are public. Every write, and the reads of accounts, contacts,
// analytics and auth/me, need a bearer token or the dashboard's session — see
// AuthenticateApi. Route::publicReadResource and the bindings of collection,
// color_set and product_type are in AppServiceProvider.

// At most 18 digits, so an id past PHP's int is a 404, and MySQL never reads "1abc" as 1.
Route::patterns(array_fill_keys(
    ['product', 'product_type', 'material', 'collection', 'color', 'color_set', 'size', 'event', 'user', 'image', 'variant', 'photo'],
    '[0-9]{1,18}',
));

Route::publicReadResource('product-types', ProductTypeController::class);
Route::publicReadResource('materials', MaterialController::class);
Route::publicReadResource('collections', CollectionController::class);
Route::publicReadResource('colors', ColorController::class);
Route::publicReadResource('color-sets', ColorSetController::class);
Route::publicReadResource('sizes', SizeController::class);
Route::publicReadResource('events', EventController::class);

Route::get('products/facets', [ProductController::class, 'facets']);
Route::publicReadResource('products', ProductController::class);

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
