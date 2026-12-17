<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StoreController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'home'])->name('store.home');
Route::get('/products', [StoreController::class, 'products'])->name('store.products');
Route::get('/products/{product}', [StoreController::class, 'product'])->where('product', '[0-9]{1,18}')->name('store.product');
Route::view('/terms', 'store.terms')->name('store.terms');
Route::view('/privacy', 'store.privacy')->name('store.privacy');
// The catalogue is drawn by JS, so a crawler finds the pieces, and their photographs, only through here.
Route::get('/sitemap.xml', [StoreController::class, 'sitemap']);

Route::view('/auth', 'auth.index')->middleware('guest')->name('login');

// The same sign-out as the API's, then back to the shop.
Route::post('/logout', function (Request $request, AuthController $auth) {
    $auth->logout($request);

    return redirect()->route('store.home');
})->name('logout');

Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::redirect('/', '/dashboard/home');
    Route::get('/home', [DashboardController::class, 'home'])->name('home');
    Route::view('/products', 'dashboard.products')->name('products');
    Route::view('/events', 'dashboard.events')->name('events');
    Route::get('/events/preview', [DashboardController::class, 'eventPreview'])->name('events.preview');
    Route::get('/types', [DashboardController::class, 'types'])->name('types');
    Route::get('/colors', [DashboardController::class, 'colors'])->name('colors');
    Route::get('/collections', [DashboardController::class, 'collections'])->name('collections');
    Route::view('/contacts', 'dashboard.contacts')->name('contacts');
});
