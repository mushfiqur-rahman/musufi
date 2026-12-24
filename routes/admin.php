<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AppearanceController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BlockedPhoneController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ConnectionController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CourierCheckController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\ExpenseTypeController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ManualOrderController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PaymentAccountController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReturnRequestController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\SupplierController;
use Illuminate\Support\Facades\Route;

// The admin: /admin, names start with "admin.". The "auth" and "staff" middleware
// already apply (see bootstrap/app.php). Every route below must also sit in a
// "can:" group. AdminAccessTest fails if one does not.

$can = fn (Permission $permission) => 'can:'.$permission->value;

Route::middleware($can(Permission::ViewDashboard))->get('/', DashboardController::class)->name('dashboard');

Route::middleware($can(Permission::ManageOrders))->group(function () {
    Route::get('/orders/new', [ManualOrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [ManualOrderController::class, 'store'])->name('orders.store');
    Route::post('/orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');
    Route::put('/orders/{order}/payment', [OrderController::class, 'payment'])->name('orders.payment');
    Route::put('/orders/{order}/shipping', [OrderController::class, 'shipping'])->name('orders.shipping');
    Route::post('/orders/{order}/courier-check', CourierCheckController::class)->middleware('throttle:forms')->name('orders.courier-check');
    Route::post('/orders/{order}/payment-check', [OrderController::class, 'checkPayment'])->middleware('throttle:forms')->name('orders.payment-check');
    Route::put('/returns/{return}', [ReturnRequestController::class, 'update'])->name('returns.update');
    Route::post('/blocked-phones', [BlockedPhoneController::class, 'store'])->name('blocked-phones.store');
    Route::delete('/blocked-phones/{blockedPhone}', [BlockedPhoneController::class, 'destroy'])->name('blocked-phones.destroy');
});
Route::middleware($can(Permission::ViewOrders))->group(function () {
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/export', [OrderController::class, 'export'])->name('orders.export');
    Route::get('/orders/invoices', [OrderController::class, 'invoices'])->name('orders.invoices');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/returns', [ReturnRequestController::class, 'index'])->name('returns.index');
    Route::get('/blocked-phones', [BlockedPhoneController::class, 'index'])->name('blocked-phones.index');
});

Route::middleware($can(Permission::ManageProducts))->group(function () {
    Route::resource('products', ProductController::class)->except(['index', 'show']);
    Route::delete('/products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->name('products.images.destroy');
    Route::post('/products/{product}/images/{image}/main', [ProductImageController::class, 'main'])->name('products.images.main');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::put('/inventory/{variant}', [InventoryController::class, 'update'])->name('inventory.update');
});
Route::middleware($can(Permission::ViewProducts))->group(function () {
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
});

Route::middleware($can(Permission::ViewCustomers))->group(function () {
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
});
Route::middleware($can(Permission::ManageCustomers))->group(function () {
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::resource('messages', MessageController::class)->only(['update', 'destroy']);
});

Route::middleware($can(Permission::ManageMarketing))->group(function () {
    Route::resource('coupons', CouponController::class)->except('show');
    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
});

Route::middleware($can(Permission::ManageContent))->group(function () {
    Route::resource('banners', BannerController::class)->except('show');
    Route::resource('pages', PageController::class)->except('show');
    Route::resource('faqs', FaqController::class)->except('show');
    Route::resource('posts', PostController::class)->except('show');
    Route::get('/appearance', [AppearanceController::class, 'edit'])->name('appearance.edit');
    Route::put('/appearance', [AppearanceController::class, 'update'])->name('appearance.update');
});

Route::middleware($can(Permission::ManageFinance))->group(function () {
    Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('expense-types', ExpenseTypeController::class)->only(['store', 'update', 'destroy']);
    Route::resource('purchases', PurchaseController::class)->only(['index', 'store', 'destroy']);
    Route::resource('suppliers', SupplierController::class)->only(['store', 'update', 'destroy']);
    Route::get('/reports', ReportController::class)->name('reports');
});

Route::middleware($can(Permission::ManageSettings))->group(function () {
    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/test-email', [SettingController::class, 'testEmail'])->middleware('throttle:forms')->name('settings.test-email');
});

// Whoever changes these keys decides where the money goes, so the password is asked again.
Route::middleware([$can(Permission::ManageSettings), 'password.confirm'])->group(function () {
    Route::resource('payment-accounts', PaymentAccountController::class)->except('show')->parameters(['payment-accounts' => 'account']);
    Route::get('/connections', [ConnectionController::class, 'index'])->name('connections.index');
    Route::put('/connections/{service}', [ConnectionController::class, 'update'])->name('connections.update');
    Route::delete('/connections/{service}', [ConnectionController::class, 'destroy'])->name('connections.destroy');
});

Route::middleware([$can(Permission::ManageStaff), 'password.confirm'])->group(function () {
    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])->middleware('throttle:forms')->name('staff.store');
    Route::put('/staff/{user}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{user}', [StaffController::class, 'destroy'])->name('staff.destroy');
    Route::delete('/staff/{user}/two-factor', [StaffController::class, 'resetTwoFactor'])->name('staff.two-factor');
    Route::resource('roles', RoleController::class)->except('show');
});

Route::middleware($can(Permission::ViewActivity))->get('/activity', ActivityController::class)->name('activity');
