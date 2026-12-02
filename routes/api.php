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
use App\Http\Controllers\Api\ProductSizeController;
use App\Http\Controllers\Api\ProductTypeController;
use App\Http\Controllers\Api\ProductVariantController;
use App\Http\Controllers\Api\SizeController;
use App\Http\Controllers\Api\StorefrontEventController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Catalogue reads are public. Every write, and the reads of accounts, contacts,
// analytics and auth/me, need a bearer token or the dashboard's session — see
// AuthenticateApi.

// At most 18 digits, so an id past PHP's int is a 404 rather than a TypeError.
Route::patterns(['id' => '[0-9]{1,18}', 'image' => '[0-9]{1,18}', 'variant' => '[0-9]{1,18}', 'photo' => '[0-9]{1,18}']);

$lookup = function (string $path, string $controller) {
    Route::get($path, [$controller, 'index']);
    Route::get("{$path}/{id}", [$controller, 'show']);

    Route::middleware('auth.api')->group(function () use ($path, $controller) {
        Route::post($path, [$controller, 'store']);
        Route::put("{$path}/{id}", [$controller, 'update']);
        Route::delete("{$path}/{id}", [$controller, 'destroy']);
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

Route::get('collections/{id}/color-sets', [CollectionController::class, 'colorSets']);
Route::get('products/{id}/variants', [ProductVariantController::class, 'index']);
Route::get('products/{id}/images', [ProductImageController::class, 'index']);
Route::get('products/{id}/sizes', [ProductSizeController::class, 'index']);

Route::middleware('auth.api')->group(function () {
    Route::put('collections/{id}/color-sets', [CollectionController::class, 'replaceColorSets']);
    Route::post('collections/{id}/cover', [CollectionController::class, 'storeCover']);
    Route::delete('collections/{id}/cover', [CollectionController::class, 'destroyCover']);

    Route::post('products/{id}/variants', [ProductVariantController::class, 'store']);
    Route::delete('products/{id}/variants/{variant}', [ProductVariantController::class, 'destroy']);

    Route::post('products/{id}/images', [ProductImageController::class, 'store']);
    Route::post('products/{id}/images/upload', [ProductImageController::class, 'upload']);
    Route::put('products/{id}/images/{image}', [ProductImageController::class, 'update']);
    Route::delete('products/{id}/images/{image}', [ProductImageController::class, 'destroy']);

    Route::put('products/{id}/sizes', [ProductSizeController::class, 'update']);

    Route::post('events/{id}/photos', [EventPhotoController::class, 'upload']);
    Route::put('events/{id}/photos/order', [EventPhotoController::class, 'order']);
    Route::delete('events/{id}/photos/{photo}', [EventPhotoController::class, 'destroy']);

    Route::get('contacts', [ContactController::class, 'show']);
    Route::put('contacts', [ContactController::class, 'update']);

    Route::get('users', [UserController::class, 'index']);
    Route::get('users/{id}', [UserController::class, 'show']);

    Route::get('auth/me', [AuthController::class, 'me']);
    Route::get('analytics/overview', [AnalyticsController::class, 'overview']);
});

// The lockout counts wrong passwords only; this caps how fast one address can
// ask which usernames exist.
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:30,1');
Route::post('auth/refresh', [AuthController::class, 'refresh']);
Route::post('auth/logout', [AuthController::class, 'logout']);

Route::post('storefront-events', [StorefrontEventController::class, 'store']);

Route::fallback(fn () => response()->json(['message' => 'Resource not found'], 404));
