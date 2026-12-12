<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Packages\Marketing\Http\Controllers\MarketerContractPdfController;
use Packages\Marketing\Http\Livewire\Panel\CustomerShow;
use Packages\Marketing\Http\Livewire\Panel\CustomersIndex;
use Packages\Marketing\Http\Livewire\Panel\Dashboard;
use Packages\Marketing\Http\Livewire\Panel\OrderCreate;
use Packages\Marketing\Http\Livewire\Panel\OrderShow;
use Packages\Marketing\Http\Livewire\Panel\OrdersIndex;
use Packages\Marketing\Http\Livewire\Panel\PayoutsPage;
use Packages\Marketing\Http\Livewire\Panel\ProfilePage;
use Packages\Marketing\Http\Livewire\Panel\TransactionsPage;
use Packages\Marketing\Http\Livewire\Panel\WalletPage;
use Packages\Marketing\Http\Livewire\Public\Landing;
use Packages\Marketing\Http\Livewire\Public\Pending;

Route::middleware('web')->group(function () {
    Route::get('/affiliate', Landing::class)->name('affiliate');

    /**
     * Entry for marketer signup CTAs.
     * - Guest → /register or /login, then back to /affiliate?apply=1
     * - Approved marketer → marketer panel
     * - Pending marketer → pending workflow
     * - Logged-in user without profile → apply form on /affiliate
     */
    Route::get('/affiliate/start', function (Request $request) {
        $applyUrl = route('affiliate', ['apply' => 1]);
        $user = $request->user();

        if ($user) {
            if ($user->marketerProfile?->isApproved()) {
                return redirect()->route('marketer.dashboard');
            }

            if ($user->marketerProfile) {
                return redirect()->route('affiliate.pending');
            }

            return redirect()->to($applyUrl);
        }

        session()->put('url.intended', $applyUrl);

        return redirect()->route($request->query('to') === 'login' ? 'login' : 'register');
    })->name('affiliate.start');

    // Old marketer OTP register URL — never serve it; send through start flow.
    Route::get('/affiliate/register', function () {
        return redirect()->route('affiliate.start');
    })->name('affiliate.register');

    Route::middleware(['auth'])->group(function () {
        Route::get('/affiliate/pending', Pending::class)->name('affiliate.pending');
        Route::get('/affiliate/contracts/{contract}/pdf', MarketerContractPdfController::class)
            ->name('affiliate.contracts.pdf');
    });

    Route::middleware(['auth', 'marketer'])->prefix('marketer')->name('marketer.')->group(function () {
        Route::get('/', Dashboard::class)->name('dashboard');
        Route::get('/customers', CustomersIndex::class)->name('customers');
        Route::get('/negotiations', CustomersIndex::class)->name('negotiations');
        Route::get('/customers/create', fn () => redirect()->route('marketer.customers', ['open' => 1]))->name('customers.create');
        Route::get('/negotiations/{negotiation}', CustomerShow::class)->name('negotiations.show');
        Route::get('/customers/{negotiation}', CustomerShow::class)->name('customers.show');
        Route::get('/orders', OrdersIndex::class)->name('orders');
        Route::get('/orders/create/{negotiation?}', OrderCreate::class)->name('orders.create');
        Route::get('/orders/{order}/edit', OrderCreate::class)->name('orders.edit');
        Route::get('/orders/{order}', OrderShow::class)->name('orders.show');
        Route::get('/wallet', WalletPage::class)->name('wallet');
        Route::get('/payouts', PayoutsPage::class)->name('payouts');
        Route::get('/transactions', TransactionsPage::class)->name('transactions');
        Route::get('/profile', ProfilePage::class)->name('profile');
    });
});
