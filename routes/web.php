<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Hub\BrandSheetController;
use App\Http\Controllers\Admin\Hub\CatalogExampleController;
use App\Http\Controllers\Admin\Hub\CategoryController;
use App\Http\Controllers\Admin\Hub\ProductController;
use App\Http\Controllers\Admin\Hub\ProductReviewController;
use App\Http\Controllers\Admin\Hub\ShopController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [LoginController::class, 'create'])->name('login');
        Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::resource('users', UserController::class)->except(['show']);

        Route::prefix('hub')->name('hub.')->group(function () {
            Route::get('/products', [ProductController::class, 'index'])->name('products.index');
            Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
            Route::post('/products/{product}/approve', [ProductReviewController::class, 'approve'])->name('products.approve');
            Route::post('/products/{product}/send-back', [ProductReviewController::class, 'sendBack'])->name('products.send-back');
            Route::post('/products/{product}/restore', [ProductReviewController::class, 'restore'])->name('products.restore');
            Route::post('/products/{product}/process', [ProductReviewController::class, 'process'])->name('products.process');

            Route::resource('shops', ShopController::class)->except(['show', 'destroy']);
            Route::post('/shops/{shop}/sync', [ShopController::class, 'sync'])->name('shops.sync');
            Route::post('/shops/{shop}/check', [ShopController::class, 'check'])->name('shops.check');
            Route::post('/shops/{shop}/import-catalog', [ShopController::class, 'importCatalog'])->name('shops.import-catalog');
            Route::get('/shops/{shop}/catalog-examples', [CatalogExampleController::class, 'index'])->name('shops.catalog-examples.index');
            Route::get('/shops/{shop}/categories', [CategoryController::class, 'index'])->name('shops.categories.index');
            Route::patch('/shops/{shop}/categories', [CategoryController::class, 'update'])->name('shops.categories.update');
            Route::get('/shops/{shop}/brands', [BrandSheetController::class, 'index'])->name('shops.brands.index');
            Route::get('/shops/{shop}/brands/{brandSheet}/edit', [BrandSheetController::class, 'edit'])->name('shops.brands.edit')->scopeBindings();
            Route::patch('/shops/{shop}/brands/{brandSheet}', [BrandSheetController::class, 'update'])->name('shops.brands.update')->scopeBindings();
        });
    });
});
