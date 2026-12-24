<?php

use App\Http\Controllers\Auth\GoogleSignInController;
use App\Http\Controllers\Auth\PhoneSignInController;
use App\Http\Controllers\Store\BlogController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\ContactController;
use App\Http\Controllers\Store\CookieChoiceController;
use App\Http\Controllers\Store\FaqController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\JustForYouController;
use App\Http\Controllers\Store\LocaleController;
use App\Http\Controllers\Store\PageController;
use App\Http\Controllers\Store\PaymentController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\Store\SeoController;
use App\Http\Controllers\Store\TrackingController;
use App\Http\Controllers\Store\UpazilaController;
use Illuminate\Support\Facades\Route;

// The storefront. No login needed. See account.php and admin.php for the rest.

// Pages that AI assistants can also read as Markdown.
Route::middleware('markdown')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/products', [CatalogController::class, 'index'])->name('products.index');
    Route::get('/category/{category}', [CatalogController::class, 'category'])->name('category');
    Route::get('/products/{product}', ProductController::class)->name('products.show');
    Route::get('/blog', [BlogController::class, 'index'])->name('blog');
    Route::get('/blog/{post}', [BlogController::class, 'show'])->name('blog.show');
    Route::get('/faq', FaqController::class)->name('faq');
    Route::get('/contact', [ContactController::class, 'show'])->name('contact');
    Route::get('/page/{page}', PageController::class)->name('page');
});
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:forms')->name('contact.store');
Route::get('/just-for-you', JustForYouController::class)->name('just-for-you');

Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::get('/cart/drawer', [CartController::class, 'drawer'])->name('cart.drawer');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{variant}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{variant}', [CartController::class, 'destroy'])->name('cart.destroy');

Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
Route::post('/checkout/quote', [CheckoutController::class, 'quote'])->middleware('throttle:quote')->name('checkout.quote');
Route::get('/order-received', [CheckoutController::class, 'received'])->name('checkout.received');

Route::get('/pay/{order}', [PaymentController::class, 'start'])->middleware('throttle:pay')->name('pay.start');
Route::get('/pay/return/{payment}', [PaymentController::class, 'back'])->middleware('throttle:pay')->name('pay.return');
Route::post('/pay/return/{payment}', [PaymentController::class, 'posted'])->withoutMiddleware('web')->where('payment', '[A-Za-z0-9]+');
Route::post('/pay/notify', [PaymentController::class, 'notify'])->middleware('throttle:pay-notify')->name('pay.notify');

Route::get('/track', [TrackingController::class, 'create'])->name('track');
Route::post('/track', [TrackingController::class, 'show'])->middleware('throttle:track')->name('track.show');

Route::get('/areas/{district}', UpazilaController::class)->whereNumber('district')->name('upazilas');
Route::post('/cookie-choice', CookieChoiceController::class)->middleware('throttle:quote')->name('cookie-choice');
Route::post('/language/{locale}', LocaleController::class)->name('locale');

// Sign in without a password. The password form and registration come from Fortify.
Route::middleware('guest')->group(function () {
    Route::get('/login/code', [PhoneSignInController::class, 'code'])->name('login.code');
    Route::post('/login/code', [PhoneSignInController::class, 'send'])->middleware('throttle:sign-in')->name('login.code.send');
    Route::post('/login/code/check', [PhoneSignInController::class, 'check'])->middleware('throttle:sign-in')->name('login.code.check');
    Route::get('/login/name', [PhoneSignInController::class, 'name'])->name('login.name');
    Route::post('/login/name', [PhoneSignInController::class, 'register'])->middleware('throttle:sign-in')->name('login.name.store');
    Route::get('/login/google', [GoogleSignInController::class, 'redirect'])->middleware('throttle:sign-in')->name('login.google');
    Route::get('/login/google/callback', [GoogleSignInController::class, 'callback'])->middleware('throttle:sign-in')->name('login.google.callback');
});

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');
