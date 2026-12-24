<?php

use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Packages\Nfc\Http\Controllers\NfcPaymentController;
use Packages\Nfc\Http\Controllers\NfcPublicController;
use Packages\Nfc\Http\Controllers\NfcReceiptController;
use Packages\Nfc\Http\Livewire\Account\CardList as AccountCardList;
use Packages\Nfc\Http\Livewire\Account\CardShow as AccountCardShow;

Route::middleware('web')->group(function () {
    Route::get('/nfc/assets/nfc-card.css', [NfcPublicController::class, 'stylesheet'])->name('nfc.assets.css');
    Route::get('/nfc/receipt/{token}', [NfcReceiptController::class, 'show'])->name('nfc.receipt');
    Route::get('/nfc/receipt/{token}/pdf', [NfcReceiptController::class, 'pdf'])->name('nfc.receipt.pdf');
    Route::get('/nfc/payment/return/{nfcPayment}', [NfcPaymentController::class, 'returnFromGateway'])
        ->middleware(SubstituteBindings::class)
        ->name('nfc.payment.return');
    Route::get('/nfc/{slug}', [NfcPublicController::class, 'show'])->name('nfc.card');
    Route::get('/nfc/{slug}/vcf', [NfcPublicController::class, 'vcf'])->name('nfc.vcf');
    Route::get('/nfc/{slug}/qr', [NfcPublicController::class, 'qr'])->name('nfc.qr');
    Route::get('/nfc/{slug}/qr.svg', [NfcPublicController::class, 'qrDownload'])->name('nfc.qr.download');
    Route::post('/nfc/{slug}/event', [NfcPublicController::class, 'event'])
        ->middleware('throttle:30,1')
        ->name('nfc.event');
    Route::post('/nfc/{slug}/pay', [NfcPaymentController::class, 'initiate'])
        ->middleware('throttle:8,1')
        ->name('nfc.pay');

    Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
        Route::get('/nfc', AccountCardList::class)->name('nfc');
        Route::get('/nfc/{card}', AccountCardShow::class)->name('nfc.show');
    });
});

// Gateway callback stays outside the web/CSRF group, matching store payments.
Route::post('/nfc/payment/callback', [NfcPaymentController::class, 'callback'])
    ->middleware(SubstituteBindings::class)
    ->name('nfc.payment.callback');
