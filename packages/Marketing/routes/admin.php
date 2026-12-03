<?php

use Illuminate\Support\Facades\Route;
use Packages\Marketing\Http\Controllers\Admin\MarketerContractPdfController;
use Packages\Marketing\Http\Livewire\Admin\ApplicationShow;
use Packages\Marketing\Http\Livewire\Admin\ApplicationsList;
use Packages\Marketing\Http\Livewire\Admin\CommissionsList;
use Packages\Marketing\Http\Livewire\Admin\ContractSettings;
use Packages\Marketing\Http\Livewire\Admin\CustomersList;
use Packages\Marketing\Http\Livewire\Admin\Dashboard;
use Packages\Marketing\Http\Livewire\Admin\MarketerRates;
use Packages\Marketing\Http\Livewire\Admin\MarketersList;
use Packages\Marketing\Http\Livewire\Admin\OrderReview;
use Packages\Marketing\Http\Livewire\Admin\OrdersList;
use Packages\Marketing\Http\Livewire\Admin\PayoutsList;
use Packages\Marketing\Http\Livewire\Admin\ProductRates;
use Packages\Marketing\Http\Livewire\Admin\Reports;

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess'])
    ->prefix('admin')
    ->group(function () {
        Route::prefix('marketer')->name('admin.marketer.')->group(function () {
            Route::get('/dashboard', Dashboard::class)->name('dashboard');
            Route::get('/contract-settings', ContractSettings::class)->name('contract-settings');
            Route::get('/applications', ApplicationsList::class)->name('applications');
            Route::get('/applications/{profile}', ApplicationShow::class)->name('applications.show');
            Route::get('/contracts/{contract}/pdf', MarketerContractPdfController::class)->name('contracts.pdf');
            Route::get('/marketers', MarketersList::class)->name('marketers');
            Route::get('/customers', CustomersList::class)->name('customers');
            Route::get('/orders', OrdersList::class)->name('orders');
            Route::get('/orders/{order}', OrderReview::class)->name('orders.show');
            Route::get('/product-rates', ProductRates::class)->name('product-rates');
            Route::get('/marketer-rates', MarketerRates::class)->name('marketer-rates');
            Route::get('/commissions', CommissionsList::class)->name('commissions');
            Route::get('/payouts', PayoutsList::class)->name('payouts');
            Route::get('/reports', Reports::class)->name('reports');
        });
    });
