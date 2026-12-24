<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\ReturnRequestController;
use App\Http\Controllers\Account\ReviewController;
use App\Http\Controllers\Account\WishlistController;
use Illuminate\Support\Facades\Route;

// The user panel: /account, names start with "account.". Login is required for all
// of it (see bootstrap/app.php). Every query must start from the signed-in user.

Route::get('/', DashboardController::class)->name('dashboard');

Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
Route::post('/orders/{order}/reorder', [OrderController::class, 'reorder'])->name('orders.reorder');
Route::post('/orders/{order}/return', ReturnRequestController::class)->middleware('throttle:forms')->name('orders.return');

Route::resource('addresses', AddressController::class)->except('show');

Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

Route::post('/reviews/{product}', ReviewController::class)->middleware('throttle:forms')->name('reviews.store');

Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
Route::get('/security', [ProfileController::class, 'security'])->name('security');
