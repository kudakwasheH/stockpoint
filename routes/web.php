<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TillController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:register');
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
});

Route::middleware(['auth', 'tenant', 'auth.session'])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('password/change', [PasswordController::class, 'edit'])->name('password.change');
    Route::put('password/change', [PasswordController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'tenant', 'auth.session', 'password.changed'])->group(function () {
    Route::get('welcome', OnboardingController::class)->middleware('can:shop.manage')->name('welcome');
    Route::get('dashboard', [DashboardController::class, 'index'])->middleware('can:dashboard.view')->name('dashboard');
    Route::get('dashboard/data', [DashboardController::class, 'data'])->middleware('can:analytics.view')->name('dashboard.data');

    Route::controller(SettingsController::class)->middleware('can:shop.manage')->group(function () {
        Route::get('settings', 'edit')->name('settings.edit');
        Route::put('settings', 'update')->name('settings.update');
    });

    /* Staff: fixed paths are declared before {user}. */
    Route::controller(StaffController::class)->prefix('staff')->name('staff.')->group(function () {
        Route::middleware('can:staff.manage')->group(function () {
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('credentials', 'credentials')->name('credentials');
            Route::get('{user}/edit', 'edit')->name('edit');
            Route::put('{user}', 'update')->name('update');
            Route::post('{user}/toggle', 'toggle')->name('toggle');
            Route::post('{user}/reset-password', 'resetPassword')->name('reset');
        });
        Route::middleware('can:staff.view')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{user}', 'show')->name('show');
        });
    });

    Route::resource('branches', BranchController::class)->only(['index', 'store', 'update'])->middleware('can:branches.manage');

    Route::resource('products', ProductController::class)->except('show')
        ->middlewareFor('index', 'can:products.view')
        ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'can:products.manage');
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('can:products.manage');
    Route::resource('suppliers', SupplierController::class)->except('show')->middleware('can:suppliers.manage');

    Route::controller(StockController::class)->prefix('stock')->name('stock.')->group(function () {
        Route::middleware('can:stock.view')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('movements', 'movements')->name('movements');
        });
        Route::middleware('can:stock.adjust')->group(function () {
            Route::get('adjust', 'adjustForm')->name('adjust');
            Route::post('adjust', 'adjust')->name('adjust.store');
            Route::get('take', 'takeForm')->name('take');
            Route::post('take', 'take')->name('take.store');
        });
        Route::middleware('can:stock.transfer')->group(function () {
            Route::get('transfer', 'transferForm')->name('transfer');
            Route::post('transfer', 'transfer')->name('transfer.store');
        });
    });

    Route::controller(PurchaseOrderController::class)->prefix('purchases')->name('purchases.')->group(function () {
        Route::middleware('can:purchases.manage')->group(function () {
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('{purchaseOrder}/cancel', 'cancel')->name('cancel');
        });
        Route::post('{purchaseOrder}/receive', 'receive')->middleware('can:purchases.receive')->name('receive');
        Route::middleware('can:purchases.view')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{purchaseOrder}', 'show')->name('show');
        });
    });

    Route::resource('customers', CustomerController::class)->except('destroy')->middleware('can:customers.manage');
    Route::post('customers/{customer}/payments', [CustomerController::class, 'payment'])->middleware('can:customers.manage')->name('customers.payment');

    Route::controller(PosController::class)->prefix('pos')->name('pos.')->middleware('can:pos.use')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('products', 'products')->name('products');
        Route::get('customers', 'customers')->name('customers');
        Route::post('checkout', 'checkout')->middleware('throttle:checkout')->name('checkout');
    });

    Route::controller(TillController::class)->prefix('register-sessions')->name('register.')->middleware('can:register.use')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('open');
        Route::get('{registerSession}', 'show')->name('show');
        Route::post('{registerSession}/close', 'close')->name('close');
    });

    Route::controller(SaleController::class)->prefix('sales')->name('sales.')->middleware('can:sales.view')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{sale}', 'show')->name('show');
        Route::get('{sale}/receipt', 'receipt')->name('receipt');
        Route::post('{sale}/void', 'void')->middleware('can:sales.void')->name('void');
    });

    Route::controller(AuditController::class)->prefix('audit')->name('audit.')->middleware('can:audit.view')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('logins', 'logins')->name('logins');
    });

    Route::controller(ReportController::class)->prefix('reports')->name('reports.')->middleware('can:analytics.view')->group(function () {
        Route::get('downloads/{reportExport}', 'download')->middleware('can:reports.export')->name('download');
        Route::get('{report}/export', 'export')->middleware('can:reports.export')->name('export');
        Route::get('{report?}', 'index')->name('index');
    });
});
