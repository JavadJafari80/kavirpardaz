<?php

use Illuminate\Support\Facades\Route;
use Packages\Consultation\Http\Livewire\CalendarManager;
use Packages\Consultation\Http\Livewire\ConsultationSettingsManager;
use Packages\Consultation\Http\Livewire\Dashboard;
use Packages\Consultation\Http\Livewire\PricingRuleManager;
use Packages\Consultation\Http\Livewire\Reports;
use Packages\Consultation\Http\Livewire\ReservationDetail;
use Packages\Consultation\Http\Livewire\ReservationList;
use Packages\Consultation\Http\Livewire\ScheduleManager;
use Packages\Consultation\Http\Livewire\TopicManager;
use Packages\Consultation\Http\Livewire\TypeManager;

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess'])
    ->prefix('admin')
    ->group(function () {
        Route::prefix('consultation')->name('consultation.admin.')->group(function () {
            Route::get('/dashboard', Dashboard::class)->name('dashboard');
            Route::get('/reservations', ReservationList::class)->name('reservations');
            Route::get('/reservations/{reservation}', ReservationDetail::class)->name('reservations.show');
            Route::get('/calendar', CalendarManager::class)->name('calendar');
            Route::get('/topics', TopicManager::class)->name('topics');
            Route::get('/types', TypeManager::class)->name('types');
            Route::get('/pricing', PricingRuleManager::class)->name('pricing');
            Route::get('/schedule', ScheduleManager::class)->name('schedule');
            Route::get('/reports', Reports::class)->name('reports');
            Route::get('/settings', ConsultationSettingsManager::class)->name('settings');
        });
    });
