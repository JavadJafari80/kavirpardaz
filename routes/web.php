<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\CheckoutController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PricingController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\SandboxGatewayController;
use App\Http\Controllers\Public\ConsultationController;
use App\Http\Controllers\Public\ServicesController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes(['verify' => true]);

// Public website routes
Route::get('/', HomeController::class)->name('home');

// The product listing and detail pages are no longer part of the public UX:
// the header mega menu links straight to each product's calculator. The old
// URLs stay registered as redirects so legacy links keep working.
Route::get('/products', [ProductController::class, 'redirectToHome'])->name('products.index');
Route::get('/products/category/{slug}', [ProductController::class, 'redirectToHome'])->name('products.category');
Route::get('/products/{slug}/price', [ProductController::class, 'pricing'])->name('products.price');
Route::get('/products/{slug}', [ProductController::class, 'redirectToPrice'])->name('products.show');

Route::get('/services', ServicesController::class)->name('services');
Route::get('/about', AboutController::class)->name('about');
Route::get('/contact', ContactController::class)->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:10,1')->name('contact.store');

Route::get('/pricing', PricingController::class)->name('pricing');

// ===== ماژول رزرو جلسات مشاوره =====
Route::get('/consultation', [ConsultationController::class, 'index'])->name('consultation.booking');
Route::get('/consultation/status/{number}', [ConsultationController::class, 'status'])->name('consultation.status');
Route::post('/consultation/pay/{number}', [ConsultationController::class, 'pay'])
    ->middleware('throttle:10,1')->name('consultation.pay');

// ===== Shared checkout & online payment =====
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::get('/payment/{orderNumber}/{trackingCode}', [CheckoutController::class, 'payment'])->name('checkout.payment');
Route::get('/payment/result/{orderNumber}/{trackingCode}', [CheckoutController::class, 'result'])->name('checkout.result');
Route::get('/payment/receipt/{orderNumber}/{trackingCode}', [CheckoutController::class, 'receipt'])->name('checkout.receipt');
Route::get('/payment/return/{payment}', [PaymentController::class, 'returnFromGateway'])->name('payment.return');

// ===== پنل کاربری مشتریان — همه پشت auth =====
Route::middleware(['auth'])->prefix('account')->name('account.')->group(function () {
    Route::get('/', \App\Livewire\Account\Dashboard::class)->name('dashboard');
    Route::get('/orders', \App\Livewire\Account\OrdersList::class)->name('orders');
    Route::get('/orders/{order}', \App\Livewire\Account\OrderDetail::class)->name('orders.show');
    Route::get('/consultations', \App\Livewire\Account\ConsultationsList::class)->name('consultations');
    Route::get('/consultations/{reservation}', \App\Livewire\Account\ConsultationDetail::class)->name('consultations.show');
    Route::get('/payments', \App\Livewire\Account\PaymentsList::class)->name('payments');
    Route::get('/invoices', \App\Livewire\Account\InvoicesList::class)->name('invoices');
    Route::get('/invoices/{quote}', \App\Livewire\Account\InvoiceDetail::class)->name('invoices.show');
    Route::get('/invoices/{quote}/pdf', \App\Http\Controllers\Account\AccountInvoiceController::class)->name('invoices.pdf');
    Route::get('/notifications', \App\Livewire\Account\NotificationsCenter::class)->name('notifications');
    Route::get('/profile', \App\Livewire\Account\ProfileForm::class)->name('profile');
    Route::get('/support', \App\Livewire\Account\SupportPage::class)->name('support');
});

// Mock bank page of the sandbox gateway (test environment only).
Route::get('/payment/sandbox/form/{reference}', SandboxGatewayController::class)->name('payment.sandbox.form');

Route::get('/403', fn () => view('403'))->name('403');

Route::get('/404', fn () => view('404'))->name('404');
