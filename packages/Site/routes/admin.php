<?php

use Illuminate\Support\Facades\Route;
use Packages\Site\Http\Livewire\Admin\AboutPageManager;

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/about-page', AboutPageManager::class)->name('admin.about-page');
    });
