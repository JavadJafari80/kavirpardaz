<?php

use App\Livewire\Admin\Catalog\RahkaranPageManager;
use Illuminate\Support\Facades\Route;
use Packages\Catalog\Http\Livewire\AttributeList;
use Packages\Catalog\Http\Livewire\CategoryList;
use Packages\Catalog\Http\Livewire\DependencyRuleList;
use Packages\Catalog\Http\Livewire\DiscountList;
use Packages\Catalog\Http\Livewire\PackageList;
use Packages\Catalog\Http\Livewire\PriceHistoryList;
use Packages\Catalog\Http\Livewire\PriceListManager;
use Packages\Catalog\Http\Livewire\ProductList;
use Packages\Catalog\Http\Livewire\TaxRateList;

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess'])
    ->prefix('admin')
    ->group(function () {
        Route::prefix('catalog')->name('catalog.')->group(function () {
            Route::get('/categories', CategoryList::class)->name('categories');
            Route::get('/products', ProductList::class)->name('products');
            Route::get('/rahkaran-pages/{variant?}', RahkaranPageManager::class)->name('rahkaran-pages');
            Route::get('/attributes', AttributeList::class)->name('attributes');
            Route::get('/packages', PackageList::class)->name('packages');
            Route::get('/dependencies', DependencyRuleList::class)->name('dependencies');
            Route::get('/prices', PriceListManager::class)->name('prices');
            Route::get('/discounts', DiscountList::class)->name('discounts');
            Route::get('/tax-rates', TaxRateList::class)->name('tax-rates');
            Route::get('/price-history', PriceHistoryList::class)->name('price-history');
        });
    });
