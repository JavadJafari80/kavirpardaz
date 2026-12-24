<?php

use Illuminate\Support\Facades\Route;
use Packages\Nfc\Http\Livewire\Admin\CardForm;
use Packages\Nfc\Http\Livewire\Admin\CardList;
use Packages\Nfc\Http\Livewire\Admin\CardShow;
use Packages\Nfc\Http\Livewire\Admin\Dashboard;
use Packages\Nfc\Http\Livewire\Admin\ModuleSettings;
use Packages\Nfc\Http\Livewire\Admin\NotificationSettings;
use Packages\Nfc\Http\Livewire\Admin\Reports;
use Packages\Nfc\Http\Livewire\Admin\TemplateList;
use Packages\Nfc\Http\Livewire\Admin\TransactionList;
use Packages\Nfc\Http\Livewire\Admin\TransactionShow;

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess'])
    ->prefix('admin/nfc')
    ->name('nfc.admin.')
    ->group(function () {
        Route::get('/dashboard', Dashboard::class)->name('dashboard');
        Route::get('/cards', CardList::class)->name('cards');
        Route::get('/cards/create', CardForm::class)->name('cards.create');
        Route::get('/cards/{card}/edit', CardForm::class)->name('cards.edit');
        Route::get('/cards/{card}', CardShow::class)->name('cards.show');
        Route::get('/transactions', TransactionList::class)->name('transactions');
        Route::get('/transactions/export', [TransactionList::class, 'export'])->name('transactions.export');
        Route::get('/transactions/{payment}', TransactionShow::class)->name('transactions.show');
        Route::get('/reports', Reports::class)->name('reports');
        Route::get('/templates', TemplateList::class)->name('templates');
        Route::get('/notifications', NotificationSettings::class)->name('notifications');
        Route::get('/settings', ModuleSettings::class)->name('settings');
    });
