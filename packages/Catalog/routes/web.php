<?php

use Illuminate\Support\Facades\Route;
use Packages\Catalog\Http\Controllers\ProductController;

Route::middleware('web')->group(function () {
    Route::get('/products', [ProductController::class, 'redirectToHome'])->name('products.index');
    Route::get('/products/category/{slug}', [ProductController::class, 'redirectToHome'])->name('products.category');
    Route::get('/products/{slug}/price', [ProductController::class, 'pricing'])->name('products.price');
    Route::get('/products/{slug}', [ProductController::class, 'redirectToPrice'])->name('products.show');
});
