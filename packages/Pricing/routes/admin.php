<?php

use Illuminate\Support\Facades\Route;
use Packages\Pricing\Http\Livewire\Admin\BundleQuestionManager;
use Packages\Pricing\Http\Livewire\Admin\PricingPlanManager;

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess'])
    ->prefix('admin')
    ->group(function () {
        Route::prefix('catalog')->name('catalog.')->group(function () {
            Route::get('/pricing-plans', PricingPlanManager::class)->name('pricing-plans');
            Route::get('/bundle-questions', BundleQuestionManager::class)->name('bundle-questions');
        });
    });
