<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockTransactionController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// -----------------------------------------------
// Landing
// -----------------------------------------------
Route::get('/', fn () => redirect()->route('dashboard'));

// -----------------------------------------------
// Authenticated routes
// -----------------------------------------------
Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Profile (bawaan Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Master data
    Route::resource('categories', CategoryController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('suppliers', SupplierController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    // Produk
    Route::resource('products', ProductController::class);

    // Stok Transaksi
    Route::resource('stock-transactions', StockTransactionController::class)
        ->only(['index', 'create', 'store']);

    // Purchase Order
    Route::resource('purchase-orders', PurchaseOrderController::class)
        ->except(['show']);                                         // show override di bawah

    Route::get('purchase-orders/{purchase_order}', [PurchaseOrderController::class, 'show'])
        ->name('purchase-orders.show');

    Route::post('purchase-orders/{purchase_order}/confirm', [PurchaseOrderController::class, 'confirm'])
        ->name('purchase-orders.confirm');

    Route::post('purchase-orders/{purchase_order}/receive', [PurchaseOrderController::class, 'receive'])
        ->name('purchase-orders.receive');

    // Laporan
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('stock',     [ReportController::class, 'stock'])->name('stock');
        Route::get('mutations', [ReportController::class, 'mutations'])->name('mutations');
        Route::get('export',    [ReportController::class, 'export'])->name('export');
    });
});

require __DIR__ . '/auth.php';
