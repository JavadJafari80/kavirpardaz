<?php

use Illuminate\Support\Facades\Route;
use Packages\Sales\Http\Controllers\QuotePdfController;
use Packages\Sales\Http\Livewire\Admin\OrderDetail;
use Packages\Sales\Http\Livewire\Admin\OrderList;
use Packages\Sales\Http\Livewire\Admin\PhoneQuoteCreate;
use Packages\Sales\Http\Livewire\Admin\PhoneQuoteDiscountGate;
use Packages\Sales\Http\Livewire\Admin\PhoneQuoteList;
use Packages\Sales\Http\Livewire\Admin\PhoneQuoteShow;
use Packages\Sales\Http\Livewire\Admin\QuoteDetail;
use Packages\Sales\Http\Livewire\Admin\QuoteList;

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess'])
    ->prefix('admin')
    ->group(function () {
        Route::prefix('crm')->name('admin.crm.')->group(function () {
            Route::get('/quotes', QuoteList::class)->name('quotes');
            Route::get('/quotes/{quote}', QuoteDetail::class)->name('quotes.show');
            Route::get('/quotes/{quote}/pdf', QuotePdfController::class)->name('quotes.pdf');
            Route::get('/orders', OrderList::class)->name('orders');
            Route::get('/orders/{order}', OrderDetail::class)->name('orders.show');
        });

        Route::prefix('phone-quotes')->name('admin.phone-quotes.')->group(function () {
            Route::get('/', PhoneQuoteList::class)->name('index');
            Route::get('/create', PhoneQuoteCreate::class)->name('create');
            Route::get('/discount', PhoneQuoteDiscountGate::class)->name('discount');
            Route::get('/{quote}', PhoneQuoteShow::class)->name('show');
        });
    });
