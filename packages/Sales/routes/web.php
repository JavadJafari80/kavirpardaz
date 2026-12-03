<?php

use Illuminate\Support\Facades\Route;
use Packages\Sales\Http\Controllers\CheckoutController;
use Packages\Sales\Http\Controllers\PhoneQuoteController;

Route::middleware('web')->group(function () {
    Route::get('/quote/view/{token}', [PhoneQuoteController::class, 'show'])->name('phone-quote.show');
    Route::get('/quote/view/{token}/pdf', [PhoneQuoteController::class, 'pdf'])->name('phone-quote.pdf');
    Route::post('/quote/view/{token}/pay', [PhoneQuoteController::class, 'pay'])
        ->middleware('throttle:10,1')
        ->name('phone-quote.pay');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
});
