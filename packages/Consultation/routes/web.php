<?php

use Illuminate\Support\Facades\Route;
use Packages\Consultation\Http\Controllers\ConsultationController;

Route::middleware('web')->group(function () {
    Route::get('/consultation', [ConsultationController::class, 'index'])->name('consultation.booking');
    Route::get('/consultation/status/{number}', [ConsultationController::class, 'status'])->name('consultation.status');
    Route::post('/consultation/pay/{number}', [ConsultationController::class, 'pay'])
        ->middleware('throttle:10,1')
        ->name('consultation.pay');
});
