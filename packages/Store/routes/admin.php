<?php

use Illuminate\Support\Facades\Route;
use Packages\Store\Http\Livewire\Admin\AttributeList;
use Packages\Store\Http\Livewire\Admin\BrandList;
use Packages\Store\Http\Livewire\Admin\CategoryList;
use Packages\Store\Http\Livewire\Admin\CouponManager;
use Packages\Store\Http\Livewire\Admin\Dashboard;
use Packages\Store\Http\Livewire\Admin\InventoryManager;
use Packages\Store\Http\Livewire\Admin\OrderList;
use Packages\Store\Http\Livewire\Admin\ProductForm;
use Packages\Store\Http\Livewire\Admin\ProductList;
use Packages\Store\Http\Livewire\Admin\ReviewList;
use Packages\Store\Http\Livewire\Admin\ShippingMethodManager;
use Packages\Store\Http\Livewire\Admin\ShopSettings;

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess'])
    ->prefix('admin')
    ->group(function () {
        Route::prefix('store')->name('store.')->group(function () {
            Route::get('/dashboard', Dashboard::class)->name('dashboard');
            Route::get('/products', ProductList::class)->name('products');
            Route::get('/products/create', ProductForm::class)->name('products.create');
            Route::get('/products/{storeProduct}/edit', ProductForm::class)->name('products.edit');
            Route::get('/categories', CategoryList::class)->name('categories');
            Route::get('/attributes', AttributeList::class)->name('attributes');
            Route::get('/brands', BrandList::class)->name('brands');
            Route::get('/orders', OrderList::class)->name('orders');
            Route::get('/inventory', InventoryManager::class)->name('inventory');
            Route::get('/reviews', ReviewList::class)->name('reviews');
            Route::get('/coupons', CouponManager::class)->name('coupons');
            Route::get('/shipping-methods', ShippingMethodManager::class)->name('shipping-methods');
            Route::get('/settings', ShopSettings::class)->name('settings');
        });
    });
