<?php

use App\Http\Controllers\StoreController;
use App\Models\Event;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'home'])->name('store.home');
Route::view('/products', 'store.products')->name('store.products');
Route::get('/products/{product}', [StoreController::class, 'product'])->whereNumber('product')->name('store.product');
Route::view('/terms', 'store.terms')->name('store.terms');
Route::view('/privacy', 'store.privacy')->name('store.privacy');
// The catalogue is drawn by JS, so a crawler finds the pieces only through here.
Route::get('/sitemap.xml', fn () => response()->view('store.sitemap', ['productIds' => Product::orderBy('id')->pluck('id')])
    ->header('Content-Type', 'application/xml'));

Route::view('/auth', 'auth.index')->middleware('guest')->name('login');

Route::post('/logout', function (Request $request) {
    Auth::user()?->increment('token_version');
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('store.home');
})->name('logout');

// Each page is a shell its own script fills from the API.
Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::redirect('/', '/dashboard/home');
    Route::view('/home', 'dashboard.home')->name('home');
    Route::view('/products', 'dashboard.products')->name('products');
    Route::view('/events', 'dashboard.events')->name('events');
    // The newest event as the home page's "Por onde andamos" draws it, for the Eventos page to preview.
    Route::get('/events/preview', fn () => view('dashboard.event-preview', [
        'editions' => Event::series()->first(),
        'today' => now('Europe/Lisbon')->toDateString(),
    ]))->name('events.preview');
    Route::view('/types', 'dashboard.types')->name('types');
    Route::view('/colors', 'dashboard.colors')->name('colors');
    Route::view('/collections', 'dashboard.collections')->name('collections');
    Route::view('/contacts', 'dashboard.contacts')->name('contacts');
});
