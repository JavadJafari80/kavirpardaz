<?php

use Illuminate\Support\Facades\Route;
use Packages\Customers\Http\Livewire\CustomerDetail;
use Packages\Customers\Http\Livewire\CustomerList;
use Packages\Customers\Http\Livewire\LeadList;

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess'])
    ->prefix('admin')
    ->group(function () {
        Route::prefix('crm')->name('admin.crm.')->group(function () {
            Route::get('/customers', CustomerList::class)->name('customers');
            Route::get('/customers/create', CustomerList::class)->name('customers.create');
            Route::get('/customers/{customer}', CustomerDetail::class)->name('customers.show');
            Route::get('/leads', LeadList::class)->name('leads');
        });
    });
