<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\BrowseController;
use App\Http\Controllers\Public\CheckoutController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\NewsletterController;
use App\Http\Controllers\Public\PricingController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\RahkaranController;
use App\Http\Controllers\Public\PhoneQuoteController;
use App\Http\Controllers\Public\SandboxGatewayController;
use App\Http\Controllers\Public\ConsultationController;
use App\Http\Controllers\Public\ServicesController;
use App\Livewire\Auth\PhoneLogin;
use App\Livewire\Auth\PhoneRegister;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes(['verify' => true, 'login' => false, 'register' => false]);

Route::middleware('guest')->group(function () {
    Route::get('login', PhoneLogin::class)->name('login');
    Route::get('register', PhoneRegister::class)->name('register');
});

// Public website routes
Route::get('/', HomeController::class)->name('home');
Route::get('/browse', BrowseController::class)->name('browse');

// The product listing and detail pages are no longer part of the public UX:
// the header mega menu links straight to each product's calculator. The old
// URLs stay registered as redirects so legacy links keep working.
Route::get('/products', [ProductController::class, 'redirectToHome'])->name('products.index');
Route::get('/products/category/{slug}', [ProductController::class, 'redirectToHome'])->name('products.category');

// Rahkaran intro pages (inquiry-only — no calculator/cart). Must be before {slug} catch-alls.
Route::get('/products/rahkaran/cloud', [RahkaranController::class, 'cloud'])->name('products.rahkaran.cloud');
Route::get('/products/rahkaran/on-premise', [RahkaranController::class, 'onPremise'])->name('products.rahkaran.on-premise');
Route::post('/products/rahkaran/inquire', [RahkaranController::class, 'inquire'])
    ->middleware('throttle:8,1')
    ->name('products.rahkaran.inquire');

Route::get('/products/{slug}/price', [ProductController::class, 'pricing'])->name('products.price');
Route::get('/products/{slug}', [ProductController::class, 'redirectToPrice'])->name('products.show');

Route::get('/services', ServicesController::class)->name('services');
Route::get('/about', AboutController::class)->name('about');
Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/contact', ContactController::class)->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:10,1')->name('contact.store');
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:5,1')->name('newsletter.store');

Route::get('/pricing', PricingController::class)->name('pricing');
Route::get('/pricing/configurator', [PricingController::class, 'configurator'])->name('pricing.configurator');
Route::get('/search', \App\Livewire\Public\CatalogSearchPage::class)->name('catalog.search');

// ===== ماژول رزرو جلسات مشاوره =====
Route::get('/consultation', [ConsultationController::class, 'index'])->name('consultation.booking');
Route::get('/consultation/status/{number}', [ConsultationController::class, 'status'])->name('consultation.status');
Route::post('/consultation/pay/{number}', [ConsultationController::class, 'pay'])
    ->middleware('throttle:10,1')->name('consultation.pay');

// ===== پیش‌فاکتور تلفنی — لینک امن مشتری =====
Route::get('/quote/view/{token}', [PhoneQuoteController::class, 'show'])->name('phone-quote.show');
Route::get('/quote/view/{token}/pdf', [PhoneQuoteController::class, 'pdf'])->name('phone-quote.pdf');
Route::post('/quote/view/{token}/pay', [PhoneQuoteController::class, 'pay'])
    ->middleware('throttle:10,1')
    ->name('phone-quote.pay');

// ===== Shared checkout & online payment =====
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
// Static payment paths MUST be registered before payment/{orderNumber}/{trackingCode}
// otherwise "return" / "result" / "receipt" / "sandbox" are swallowed as orderNumber.
Route::get('/payment/return/{payment}', [PaymentController::class, 'returnFromGateway'])->name('payment.return');
Route::get('/payment/result/{orderNumber}/{trackingCode}', [CheckoutController::class, 'result'])->name('checkout.result');
Route::get('/payment/receipt/{orderNumber}/{trackingCode}', [CheckoutController::class, 'receipt'])->name('checkout.receipt');
Route::get('/payment/sandbox/form/{reference}', SandboxGatewayController::class)->name('payment.sandbox.form');
Route::get('/payment/{orderNumber}/{trackingCode}', [CheckoutController::class, 'payment'])->name('checkout.payment');

// ===== فروشگاه سخت‌افزار عمومی (store_*) =====
Route::prefix('shop')->name('shop.')->group(function () {
    Route::get('/', \App\Livewire\Public\Shop\ShopHome::class)->name('index');
    Route::get('/cart', \App\Livewire\Public\Shop\CartPage::class)->name('cart');
    Route::get('/checkout', \App\Livewire\Public\Shop\StoreCheckout::class)->name('checkout');
    Route::get('/compare', \App\Livewire\Public\Shop\ComparePage::class)->name('compare');
    Route::get('/brand/{slug}', \App\Livewire\Public\Shop\BrandShow::class)->name('brand');
    Route::get('/category/{slug}', \App\Livewire\Public\Shop\CategoryShow::class)->name('category');
    Route::get('/product/{slug}', \App\Livewire\Public\Shop\ProductShow::class)->name('product');
    Route::get('/payment/{orderNumber}/{trackingCode}', \App\Livewire\Public\Shop\PaymentPage::class)->name('payment.show');
    Route::get('/payment/result/{orderNumber}/{trackingCode}', \App\Livewire\Public\Shop\PaymentResult::class)->name('payment.result');
});

// ===== پنل کاربری مشتریان — همه پشت auth =====
Route::middleware(['auth'])->prefix('account')->name('account.')->group(function () {
    Route::get('/', \App\Livewire\Account\Dashboard::class)->name('dashboard');
    Route::get('/orders', \App\Livewire\Account\OrdersList::class)->name('orders');
    Route::get('/orders/{order}', \App\Livewire\Account\OrderDetail::class)->name('orders.show');
    Route::get('/wishlist', \App\Livewire\Account\StoreWishlist::class)->name('wishlist');
    Route::get('/store-orders', \App\Livewire\Account\StoreOrdersList::class)->name('store-orders');
    Route::get('/consultations', \App\Livewire\Account\ConsultationsList::class)->name('consultations');
    Route::get('/consultations/{reservation}', \App\Livewire\Account\ConsultationDetail::class)->name('consultations.show');
    Route::get('/payments', \App\Livewire\Account\PaymentsList::class)->name('payments');
    Route::get('/wallet', \App\Livewire\Account\WalletPage::class)->name('wallet');
    Route::get('/wallet/charge', \App\Livewire\Account\WalletCharge::class)->name('wallet.charge');
    Route::get('/invoices', \App\Livewire\Account\InvoicesList::class)->name('invoices');
    Route::get('/invoices/{quote}', \App\Livewire\Account\InvoiceDetail::class)->name('invoices.show');
    Route::get('/invoices/{quote}/pdf', \App\Http\Controllers\Account\AccountInvoiceController::class)->name('invoices.pdf');
    Route::get('/notifications', \App\Livewire\Account\NotificationsCenter::class)->name('notifications');
    Route::get('/profile', \App\Livewire\Account\ProfileForm::class)->name('profile');
    Route::get('/support', \App\Livewire\Account\SupportPage::class)->name('support');
});

Route::get('/403', fn () => view('403'))->name('403');

Route::get('/404', fn () => view('404'))->name('404');
