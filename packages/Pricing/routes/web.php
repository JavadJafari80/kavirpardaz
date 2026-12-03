<?php

use Illuminate\Support\Facades\Route;
use Packages\Pricing\Http\Controllers\PricingController;

Route::middleware('web')->group(function () {
    Route::get('/pricing', PricingController::class)->name('pricing');
    Route::get('/pricing/configurator', [PricingController::class, 'configurator'])->name('pricing.configurator');
});
