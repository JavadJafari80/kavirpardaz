<?php

use Illuminate\Support\Facades\Route;
use Packages\Site\Http\Controllers\AboutController;
use Packages\Site\Http\Controllers\BrowseController;
use Packages\Site\Http\Controllers\ContactController;
use Packages\Site\Http\Controllers\HomeController;
use Packages\Site\Http\Controllers\NewsletterController;
use Packages\Site\Http\Controllers\ServicesController;

Route::middleware('web')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/browse', BrowseController::class)->name('browse');
    Route::get('/services', ServicesController::class)->name('services');
    Route::get('/about', AboutController::class)->name('about');
    Route::get('/contact', ContactController::class)->name('contact');
    Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:10,1')->name('contact.store');
    Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:5,1')->name('newsletter.store');
});
