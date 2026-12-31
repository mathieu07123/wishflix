<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GameController::class, 'index'])->name('home');

Route::get('/game/{id}', [GameController::class, 'show'])
    ->whereNumber('id')
    ->name('games.show');

Route::middleware(['auth', 'can:admin'])->group(function () {
    Route::resource('games', GameController::class)->except(['index', 'show']);
});
Route::resource('categories', CategoryController::class)->except(['show']);
Route::resource('platforms', PlatformController::class)->except(['show']);

Route::middleware('auth')->group(function () {
    Route::post('/wishlist/{game}', [WishlistController::class, 'store'])->name('wishlist.store');
});

Route::get('/wishlist', function () {
    return view('wishlist');
})->name('wishlist');

require __DIR__.'/auth.php';
