<?php

use Illuminate\Support\Facades\Route;
use Packages\Account\Http\Controllers\AccountInvoiceController;
use Packages\Account\Http\Livewire\ConsultationDetail;
use Packages\Account\Http\Livewire\ConsultationsList;
use Packages\Account\Http\Livewire\Dashboard;
use Packages\Account\Http\Livewire\InvoiceDetail;
use Packages\Account\Http\Livewire\InvoicesList;
use Packages\Account\Http\Livewire\NotificationsCenter;
use Packages\Account\Http\Livewire\OrderDetail;
use Packages\Account\Http\Livewire\OrdersList;
use Packages\Account\Http\Livewire\PaymentsList;
use Packages\Account\Http\Livewire\ProfileForm;
use Packages\Account\Http\Livewire\StoreOrdersList;
use Packages\Account\Http\Livewire\StoreWishlist;
use Packages\Account\Http\Livewire\SupportPage;
use Packages\Account\Http\Livewire\WalletCharge;
use Packages\Account\Http\Livewire\WalletPage;

Route::middleware('web')->group(function () {
    Route::middleware(['auth'])->prefix('account')->name('account.')->group(function () {
        Route::get('/', Dashboard::class)->name('dashboard');
        Route::get('/orders', OrdersList::class)->name('orders');
        Route::get('/orders/{order}', OrderDetail::class)->name('orders.show');
        Route::get('/wishlist', StoreWishlist::class)->name('wishlist');
        Route::get('/store-orders', StoreOrdersList::class)->name('store-orders');
        Route::get('/consultations', ConsultationsList::class)->name('consultations');
        Route::get('/consultations/{reservation}', ConsultationDetail::class)->name('consultations.show');
        Route::get('/payments', PaymentsList::class)->name('payments');
        Route::get('/wallet', WalletPage::class)->name('wallet');
        Route::get('/wallet/charge', WalletCharge::class)->name('wallet.charge');
        Route::get('/invoices', InvoicesList::class)->name('invoices');
        Route::get('/invoices/{quote}', InvoiceDetail::class)->name('invoices.show');
        Route::get('/invoices/{quote}/pdf', AccountInvoiceController::class)->name('invoices.pdf');
        Route::get('/notifications', NotificationsCenter::class)->name('notifications');
        Route::get('/profile', ProfileForm::class)->name('profile');
        Route::get('/support', SupportPage::class)->name('support');
    });
});
