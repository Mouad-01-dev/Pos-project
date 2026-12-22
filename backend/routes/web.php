<?php

use App\Http\Controllers\AdminCatalogController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminSaleController;
use App\Http\Controllers\AdminStockController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashierDashboardController;
use App\Http\Controllers\CashierPosController;
use App\Http\Controllers\CashierSaleController;
use App\Http\Controllers\ClientCatalogController;
use App\Http\Controllers\ClientDashboardController;
use App\Http\Controllers\ClientProfileController;
use App\Http\Controllers\ClientPurchaseController;
use App\Http\Controllers\StockAlertController;
use App\Http\Controllers\StockDashboardController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->to(auth()->user()->dashboardRoute())
    : view('welcome'))->name('welcome');

Route::post('/locale', function (Request $request) {
    $locale = $request->input('locale', config('app.locale'));
    if (! in_array($locale, ['fr', 'en', 'ar'], true)) {
        $locale = config('app.locale');
    }
    session(['locale' => $locale]);

    return redirect()->back();
})->name('locale.switch');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

/* -------------------------------------------------------------------------- */
/* ADMINISTRATEUR */
/* -------------------------------------------------------------------------- */
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/chart', [AdminDashboardController::class, 'chartData'])->name('chart');
    Route::get('/chart/fragment', [AdminDashboardController::class, 'chartFragment'])->name('chart.fragment');
    Route::get('/settings', [AdminDashboardController::class, 'settings'])->name('settings');
    Route::put('/settings', [AdminDashboardController::class, 'updateSettings'])->name('settings.update');
    Route::get('/logs', [AdminDashboardController::class, 'logs'])->name('logs');

    Route::resource('users', AdminUserController::class)->except(['show']);

    Route::resource('products', AdminCatalogController::class)->except(['show']);
    Route::get('categories', [AdminCatalogController::class, 'categories'])->name('categories.index');
    Route::post('categories', [AdminCatalogController::class, 'categoryStore'])->name('categories.store');
    Route::put('categories/{category}', [AdminCatalogController::class, 'categoryUpdate'])->name('categories.update');
    Route::delete('categories/{category}', [AdminCatalogController::class, 'categoryDestroy'])->name('categories.destroy');

    Route::get('stock', [AdminStockController::class, 'index'])->name('stock.index');
    Route::get('stock/movements', [AdminStockController::class, 'movements'])->name('stock.movements');
    Route::post('stock/{product}/adjust', [AdminStockController::class, 'adjust'])->name('stock.adjust');
    Route::put('stock/{product}/threshold', [AdminStockController::class, 'updateThreshold'])->name('stock.threshold');

    Route::get('sales/revenue', [AdminSaleController::class, 'revenue'])->name('sales.revenue');
    Route::resource('sales', AdminSaleController::class)->only(['index', 'show']);
    Route::get('sales/{sale}/invoice', [AdminSaleController::class, 'invoice'])->name('sales.invoice');
});

/* -------------------------------------------------------------------------- */
/* CAISSIER */
/* -------------------------------------------------------------------------- */
Route::middleware(['auth', 'role:cashier'])->prefix('cashier')->name('cashier.')->group(function () {
    Route::get('/', [CashierDashboardController::class, 'index'])->name('dashboard');
    Route::get('/pos', [CashierPosController::class, 'index'])->name('pos');
    Route::get('/pos/search', [CashierPosController::class, 'search'])->name('pos.search');
    Route::post('/pos/checkout', [CashierPosController::class, 'checkout'])->name('pos.checkout');

    Route::resource('sales', CashierSaleController::class)->only(['index', 'show']);
    Route::get('sales/{sale}/receipt', [CashierSaleController::class, 'receipt'])->name('sales.receipt');
    Route::get('sales/{sale}/invoice', [CashierSaleController::class, 'invoice'])->name('sales.invoice');
});

/* -------------------------------------------------------------------------- */
/* GESTIONNAIRE DE STOCK */
/* -------------------------------------------------------------------------- */
Route::middleware(['auth', 'role:stock_manager'])->prefix('stock-manager')->name('stock.')->group(function () {
    Route::get('/', [StockDashboardController::class, 'index'])->name('dashboard');

    Route::resource('products', StockProductController::class)->except(['show']);
    Route::get('categories', [StockProductController::class, 'categories'])->name('categories.index');
    Route::post('categories', [StockProductController::class, 'categoryStore'])->name('categories.store');
    Route::put('categories/{category}', [StockProductController::class, 'categoryUpdate'])->name('categories.update');
    Route::delete('categories/{category}', [StockProductController::class, 'categoryDestroy'])->name('categories.destroy');

    Route::get('movements', [StockMovementController::class, 'index'])->name('movements.index');
    Route::get('movements/create', [StockMovementController::class, 'create'])->name('movements.create');
    Route::post('movements', [StockMovementController::class, 'store'])->name('movements.store');

    Route::get('alerts', [StockAlertController::class, 'index'])->name('alerts.index');
    Route::put('alerts/{product}/threshold', [StockAlertController::class, 'updateThreshold'])->name('alerts.threshold');
    Route::get('demand', [StockAlertController::class, 'mostDemanded'])->name('demand');
});

/* -------------------------------------------------------------------------- */
/* CLIENT */
/* -------------------------------------------------------------------------- */
Route::middleware(['auth', 'role:client'])->prefix('client')->name('client.')->group(function () {
    Route::get('/', [ClientDashboardController::class, 'index'])->name('dashboard');
    Route::get('catalog', [ClientCatalogController::class, 'index'])->name('catalog.index');
    Route::get('catalog/{product}', [ClientCatalogController::class, 'show'])->name('catalog.show');

    Route::get('purchases', [ClientPurchaseController::class, 'index'])->name('purchases.index');
    Route::get('purchases/{sale}', [ClientPurchaseController::class, 'show'])->name('purchases.show');
    Route::get('purchases/{sale}/invoice', [ClientPurchaseController::class, 'invoice'])->name('purchases.invoice');

    Route::get('profile', [ClientProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ClientProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ClientProfileController::class, 'updatePassword'])->name('profile.password');
});
