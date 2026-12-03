<?php

use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Packages\Store\Http\Controllers\StorePaymentController;
use Packages\Store\Http\Livewire\Public\BrandShow;
use Packages\Store\Http\Livewire\Public\CartPage;
use Packages\Store\Http\Livewire\Public\CategoryShow;
use Packages\Store\Http\Livewire\Public\ComparePage;
use Packages\Store\Http\Livewire\Public\PaymentPage;
use Packages\Store\Http\Livewire\Public\PaymentResult;
use Packages\Store\Http\Livewire\Public\ProductShow;
use Packages\Store\Http\Livewire\Public\ShopHome;
use Packages\Store\Http\Livewire\Public\StoreCheckout;

Route::middleware('web')->prefix('shop')->name('shop.')->group(function () {
    Route::get('/', ShopHome::class)->name('index');
    Route::get('/cart', CartPage::class)->name('cart');
    Route::get('/checkout', StoreCheckout::class)->name('checkout');
    Route::get('/compare', ComparePage::class)->name('compare');
    Route::get('/brand/{slug}', BrandShow::class)->name('brand');
    Route::get('/category/{slug}', CategoryShow::class)->name('category');
    Route::get('/product/{slug}', ProductShow::class)->name('product');
    Route::get('/payment/{orderNumber}/{trackingCode}', PaymentPage::class)->name('payment.show');
    Route::get('/payment/result/{orderNumber}/{trackingCode}', PaymentResult::class)->name('payment.result');
});

// Store initiate: tracking pair + web/CSRF (parity with software payment.initiate).
Route::post('/store/payment/initiate/{orderNumber}/{trackingCode}', [StorePaymentController::class, 'initiate'])
    ->name('store.payment.initiate')
    ->middleware(['web', 'throttle:10,1']);

Route::post('/store/payment/callback', [StorePaymentController::class, 'callback'])
    ->name('store.payment.callback')
    ->middleware(SubstituteBindings::class);

// Bound by transaction_reference (see StorePayment::getRouteKeyName), not sequential id.
Route::get('/store/payment/return/{storePayment}', [StorePaymentController::class, 'returnFromGateway'])
    ->name('store.payment.return')
    ->middleware(['web', SubstituteBindings::class]);
