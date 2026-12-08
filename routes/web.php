<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use Packages\Sales\Http\Controllers\CheckoutController;
use App\Http\Controllers\Public\RahkaranController;
use App\Http\Controllers\Public\SandboxGatewayController;
use App\Livewire\Auth\PhoneLogin;
use App\Livewire\Auth\PhoneRegister;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// SEO: public, no auth — must stay outside private areas
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');

Auth::routes(['verify' => true, 'login' => false, 'register' => false]);

Route::middleware('guest')->group(function () {
    Route::get('login', PhoneLogin::class)->name('login');
    Route::get('register', PhoneRegister::class)->name('register');
});

// Rahkaran intro pages (inquiry-only — no calculator/cart). Must be before {slug} catch-alls.
Route::get('/products/rahkaran/cloud', [RahkaranController::class, 'cloud'])->name('products.rahkaran.cloud');
Route::get('/products/rahkaran/on-premise', [RahkaranController::class, 'onPremise'])->name('products.rahkaran.on-premise');
Route::post('/products/rahkaran/inquire', [RahkaranController::class, 'inquire'])
    ->middleware('throttle:8,1')
    ->name('products.rahkaran.inquire');

Route::get('/search', \App\Livewire\Public\CatalogSearchPage::class)->name('catalog.search');

// Static payment paths MUST stay before payment/{orderNumber}/{trackingCode}.
Route::get('/payment/return/{payment}', [PaymentController::class, 'returnFromGateway'])->name('payment.return');
Route::get('/payment/result/{orderNumber}/{trackingCode}', [CheckoutController::class, 'result'])->name('checkout.result');
Route::get('/payment/receipt/{orderNumber}/{trackingCode}', [CheckoutController::class, 'receipt'])->name('checkout.receipt');
Route::get('/payment/sandbox/form/{reference}', SandboxGatewayController::class)->name('payment.sandbox.form');
Route::get('/payment/{orderNumber}/{trackingCode}', [CheckoutController::class, 'payment'])->name('checkout.payment');

Route::get('/403', fn () => view('403'))->name('403');

Route::get('/404', fn () => view('404'))->name('404');
