<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\StoreController;
use App\Models\Collection;
use App\Models\Color;
use App\Models\ColorSet;
use App\Models\Event;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\StorefrontEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'home'])->name('store.home');
Route::view('/products', 'store.products')->name('store.products');
Route::get('/products/{product}', [StoreController::class, 'product'])->where('product', '[0-9]{1,18}')->name('store.product');
Route::view('/terms', 'store.terms')->name('store.terms');
Route::view('/privacy', 'store.privacy')->name('store.privacy');
// The catalogue is drawn by JS, so a crawler finds the pieces only through here.
Route::get('/sitemap.xml', fn () => response()->view('store.sitemap', ['productIds' => Product::orderBy('id')->pluck('id')])
    ->header('Content-Type', 'application/xml'));

Route::view('/auth', 'auth.index')->middleware('guest')->name('login');

// The same sign-out as the API's, then back to the shop.
Route::post('/logout', function (Request $request, AuthController $auth) {
    $auth->logout($request);

    return redirect()->route('store.home');
})->name('logout');

// Each page is a shell its own script fills from the API. What sits above the
// fold and decides its height (home's Por fazer strip, how many rows a list will
// have) comes with the page, so nothing jumps when the script fills in.
Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::redirect('/', '/dashboard/home');
    Route::get('/home', fn () => view('dashboard.home', [
        'unphotographed' => Product::photographed(false)->orderBy('id')->pluck('name'),
        'uncovered' => Collection::whereNull('image_url')->orderBy('id')->pluck('name'),
        'swatches' => Color::orderBy('id')->limit(3)->pluck('hex'),
        'asked' => StorefrontEvent::weekEnquiries(),
        'now' => now(),
    ]))->name('home');
    Route::view('/products', 'dashboard.products')->name('products');
    Route::view('/events', 'dashboard.events')->name('events');
    // The newest event as the home page's "Por onde andamos" draws it, for the Eventos page to preview.
    Route::get('/events/preview', fn () => view('dashboard.event-preview', [
        'editions' => Event::series()->first(),
        'today' => now('Europe/Lisbon')->toDateString(),
    ]))->name('events.preview');
    Route::get('/types', fn () => view('dashboard.types', ['rows' => ProductType::count()]))->name('types');
    Route::get('/colors', fn () => view('dashboard.colors', ['rows' => ColorSet::count()]))->name('colors');
    Route::get('/collections', fn () => view('dashboard.collections', ['rows' => Collection::count()]))->name('collections');
    Route::view('/contacts', 'dashboard.contacts')->name('contacts');
});
