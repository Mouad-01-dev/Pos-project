<?php

use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminCustomerController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminPurchaseOrderController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminSaleController;
use App\Http\Controllers\AdminSaleRequestController;
use App\Http\Controllers\AdminSettingController;
use App\Http\Controllers\AdminStockController;
use App\Http\Controllers\AdminSupplierController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\HeldSaleController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ShiftController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public authentication routes
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    /*
    |--------------------------------------------------------------------------
    | Authenticated routes (any active role)
    |--------------------------------------------------------------------------
    */
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('logout-all', [AuthController::class, 'logoutAll']);
        Route::post('change-password', [AuthController::class, 'changePassword'])
            ->middleware('throttle:6,1');
    });
});

Route::middleware('auth:sanctum')->get('ping', function () {
    return response()->json([
        'message' => 'pong',
        'user' => request()->user()->only(['id', 'name', 'email', 'role']),
    ]);
});

/*
|--------------------------------------------------------------------------
| Step 2 — Cashier
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:caissier'])
    ->prefix('cashier')
    ->group(function () {
        // Catalogue (read-only)
        Route::get('products', [ProductController::class, 'index']);
        Route::get('products/{product}', [ProductController::class, 'show'])->whereNumber('product');
        Route::get('categories', [CategoryController::class, 'index']);
        Route::get('customers', [CustomerController::class, 'index']);

        // Sales
        Route::get('sales', [SaleController::class, 'index']);
        Route::post('sales', [SaleController::class, 'store']);
        Route::get('sales/{sale}', [SaleController::class, 'show'])->whereNumber('sale');
        Route::get('sales/{sale}/receipt', [SaleController::class, 'receipt'])->whereNumber('sale');
        Route::post('sales/{sale}/requests', [SaleController::class, 'requestChange'])->whereNumber('sale');

        // Held sales
        Route::get('held-sales', [HeldSaleController::class, 'index']);
        Route::post('held-sales', [HeldSaleController::class, 'store']);
        Route::delete('held-sales/{heldSale}', [HeldSaleController::class, 'destroy'])->whereNumber('heldSale');

        // Register shifts
        Route::get('shifts/current', [ShiftController::class, 'current']);
        Route::get('shifts', [ShiftController::class, 'index']);
        Route::post('shifts/open', [ShiftController::class, 'open']);
        Route::post('shifts/close', [ShiftController::class, 'close']);
    });

/*
|--------------------------------------------------------------------------
| Step 3 — Admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:admin'])
    ->prefix('admin')
    ->group(function () {
        // Store configuration
        Route::get('settings', [AdminSettingController::class, 'index']);
        Route::put('settings', [AdminSettingController::class, 'update']);

        // Users
        Route::get('users', [AdminUserController::class, 'index']);
        Route::post('users', [AdminUserController::class, 'store']);
        Route::put('users/{user}', [AdminUserController::class, 'update'])->whereNumber('user');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->whereNumber('user');
        Route::post('users/{user}/deactivate', [AdminUserController::class, 'deactivate'])->whereNumber('user');
        Route::post('users/{user}/activate', [AdminUserController::class, 'activate'])->whereNumber('user');

        // Categories
        Route::get('categories', [AdminCategoryController::class, 'index']);
        Route::post('categories', [AdminCategoryController::class, 'store']);
        Route::put('categories/{category}', [AdminCategoryController::class, 'update'])->whereNumber('category');
        Route::delete('categories/{category}', [AdminCategoryController::class, 'destroy'])->whereNumber('category');

        // Products
        Route::get('products', [AdminProductController::class, 'index']);
        Route::post('products', [AdminProductController::class, 'store']);
        Route::get('products/{product}', [AdminProductController::class, 'show'])->whereNumber('product');
        Route::put('products/{product}', [AdminProductController::class, 'update'])->whereNumber('product');
        Route::delete('products/{product}', [AdminProductController::class, 'destroy'])->whereNumber('product');
        Route::post('products/{product}/image', [AdminProductController::class, 'uploadImage'])->whereNumber('product');

        // Stock
        Route::get('stock', [AdminStockController::class, 'index']);
        Route::get('stock/movements', [AdminStockController::class, 'movements']);
        Route::post('stock/adjust', [AdminStockController::class, 'adjust']);

        // Customers (loyalty supervision; full client space arrives in step 5)
        Route::get('customers', [AdminCustomerController::class, 'index']);
        Route::put('customers/{customer}/loyalty', [AdminCustomerController::class, 'adjustLoyalty'])->whereNumber('customer');

        // Suppliers
        Route::get('suppliers', [AdminSupplierController::class, 'index']);
        Route::post('suppliers', [AdminSupplierController::class, 'store']);
        Route::put('suppliers/{supplier}', [AdminSupplierController::class, 'update'])->whereNumber('supplier');
        Route::delete('suppliers/{supplier}', [AdminSupplierController::class, 'destroy'])->whereNumber('supplier');

        // Purchase orders
        Route::get('purchase-orders', [AdminPurchaseOrderController::class, 'index']);
        Route::post('purchase-orders', [AdminPurchaseOrderController::class, 'store']);
        Route::put('purchase-orders/{order}', [AdminPurchaseOrderController::class, 'update'])->whereNumber('order');
        Route::delete('purchase-orders/{order}', [AdminPurchaseOrderController::class, 'destroy'])->whereNumber('order');
        Route::post('purchase-orders/{order}/receive', [AdminPurchaseOrderController::class, 'receive'])->whereNumber('order');
    });

/*
|--------------------------------------------------------------------------
| Step 4 — Admin dashboard, reports and sales supervision
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:admin'])
    ->prefix('admin')
    ->group(function () {
        // Dashboard
        Route::get('dashboard', [AdminDashboardController::class, 'index']);

        // Reports and exports
        Route::get('reports/revenue', [AdminReportController::class, 'revenue']);
        Route::get('reports/top-products', [AdminReportController::class, 'topProducts']);
        Route::get('reports/cashiers', [AdminReportController::class, 'cashiers']);
        Route::get('reports/export', [AdminReportController::class, 'export']);

        // Sales supervision
        Route::get('sales', [AdminSaleController::class, 'index']);
        Route::get('sales/{sale}', [AdminSaleController::class, 'show'])->whereNumber('sale');
        Route::get('sales/{sale}/receipt', [AdminSaleController::class, 'receipt'])->whereNumber('sale');
        Route::post('sales/{sale}/cancel', [AdminSaleController::class, 'cancel'])->whereNumber('sale');
        Route::post('sales/{sale}/refund', [AdminSaleController::class, 'refund'])->whereNumber('sale');

        // Cashier change requests
        Route::get('requests', [AdminSaleRequestController::class, 'index']);
        Route::post('requests/{saleRequest}/review', [AdminSaleRequestController::class, 'review'])->whereNumber('saleRequest');
    });

/*
|--------------------------------------------------------------------------
| Step 5 — Client space
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:client'])
    ->prefix('client')
    ->group(function () {
        Route::get('dashboard', [ClientController::class, 'dashboard']);

        Route::get('profile', [ClientController::class, 'profile']);
        Route::put('profile', [ClientController::class, 'updateProfile']);

        Route::get('purchases', [ClientController::class, 'purchases']);
        Route::get('purchases/{sale}/receipt', [ClientController::class, 'purchaseReceipt'])->whereNumber('sale');

        Route::get('loyalty', [ClientController::class, 'loyalty']);
        Route::get('promotions', [ClientController::class, 'promotions']);

        Route::get('feedback', [ClientController::class, 'feedback']);
        Route::post('feedback', [ClientController::class, 'storeFeedback']);

        Route::get('notifications', [ClientController::class, 'notifications']);
        Route::post('notifications/{notification}/read', [ClientController::class, 'markNotificationRead'])->whereNumber('notification');
    });
