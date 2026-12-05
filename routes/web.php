<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Installable app (home screen): manifest is public so the browser can read it before login.
Route::get('/manifest.webmanifest', \App\Http\Controllers\AppManifestController::class)->name('manifest');

/*
| Guest routes
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
});

/*
| Admin panel. Each area is guarded by module:<name>; see User::MODULES.
*/
Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('root');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::post('profile', [ProfileController::class, 'update'])->name('profile.update');

        // Item search is shared by POS, purchases, orders and invoices.
        Route::get('variants/search', [Admin\ProductController::class, 'search'])
            ->middleware('module:products,purchases,stock,orders,wholesale,pos')->name('variants.search');
        Route::get('customers/search', [Admin\CustomerController::class, 'search'])
            ->middleware('module:orders,wholesale,pos')->name('customers.search');

        Route::middleware('module:products')->group(function () {
            Route::resource('products', Admin\ProductController::class);
            Route::resource('brands', Admin\BrandController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('categories', Admin\CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
        });

        Route::middleware('module:purchases')->group(function () {
            Route::resource('suppliers', Admin\SupplierController::class);
            Route::resource('purchases', Admin\PurchaseController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
            Route::post('purchases/{purchase}/payments', [Admin\PurchaseController::class, 'addPayment'])->name('purchases.payments');
        });

        Route::middleware('module:stock')->prefix('stock')->name('stock.')->group(function () {
            Route::get('/', [Admin\StockController::class, 'index'])->name('index');
            Route::get('low', [Admin\StockController::class, 'lowStock'])->name('low');
            Route::get('expiry', [Admin\StockController::class, 'expiry'])->name('expiry');
            Route::get('movements', [Admin\StockController::class, 'movements'])->name('movements');
            Route::get('adjust', [Admin\StockController::class, 'adjustForm'])->name('adjust');
            Route::post('adjust', [Admin\StockController::class, 'adjust'])->name('adjust.store');
        });

        Route::middleware('module:orders')->group(function () {
            Route::resource('orders', Admin\OrderController::class)->except(['destroy']);
            Route::post('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
            Route::post('orders/{order}/cod', [Admin\OrderController::class, 'codReceived'])->name('orders.cod');
            Route::post('orders/{order}/paid', [Admin\OrderController::class, 'markPaid'])->name('orders.paid');
            Route::get('orders/{order}/slip', [Admin\OrderController::class, 'slip'])->name('orders.slip');
        });

        Route::middleware('module:wholesale')->group(function () {
            Route::resource('customers', Admin\CustomerController::class);
            Route::resource('invoices', Admin\InvoiceController::class)->only(['index', 'create', 'store', 'show']);
            Route::get('invoices/{invoice}/pdf', [Admin\InvoiceController::class, 'pdf'])->name('invoices.pdf');
            Route::post('invoices/{invoice}/void', [Admin\InvoiceController::class, 'void'])->name('invoices.void');
            Route::get('payments', [Admin\CustomerPaymentController::class, 'index'])->name('payments.index');
            Route::post('customers/{customer}/payments', [Admin\CustomerPaymentController::class, 'store'])->name('customers.payments');
            Route::delete('payments/{payment}', [Admin\CustomerPaymentController::class, 'destroy'])->name('payments.destroy');
        });

        Route::middleware('module:pos')->prefix('pos')->name('pos.')->group(function () {
            Route::get('/', [Admin\PosController::class, 'index'])->name('index');
            Route::post('/', [Admin\PosController::class, 'store'])->name('store');
            Route::get('sales', [Admin\PosController::class, 'sales'])->name('sales');
            Route::get('sales/{sale}/receipt', [Admin\PosController::class, 'receipt'])->name('receipt');
            Route::post('sales/{sale}/void', [Admin\PosController::class, 'void'])->name('void');
        });

        Route::middleware('module:expenses')->group(function () {
            Route::resource('expenses', Admin\ExpenseController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::post('expense-categories', [Admin\ExpenseController::class, 'storeCategory'])->name('expense-categories.store');
            Route::delete('expense-categories/{category}', [Admin\ExpenseController::class, 'destroyCategory'])->name('expense-categories.destroy');
        });

        Route::middleware('module:reports')->prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [Admin\ReportController::class, 'index'])->name('index');
            Route::get('{type}', [Admin\ReportController::class, 'show'])->name('show');
            Route::get('{type}/export/{format}', [Admin\ReportController::class, 'export'])->name('export');
        });

        Route::middleware('module:users')->group(function () {
            Route::resource('users', Admin\UserController::class)->except(['show']);
        });

        Route::middleware('module:settings')->group(function () {
            Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::post('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        });
    });
});
