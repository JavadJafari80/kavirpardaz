<?php

use Illuminate\Support\Facades\Route;
use Packages\Education\Http\Livewire\Admin\AccessManager;
use Packages\Education\Http\Livewire\Admin\Categories;
use Packages\Education\Http\Livewire\Admin\Courses;
use Packages\Education\Http\Livewire\Admin\Dashboard;
use Packages\Education\Http\Livewire\Admin\Modules;
use Packages\Education\Http\Livewire\Admin\Reports;
use Packages\Education\Http\Livewire\Admin\Videos;
use Packages\Education\Http\Livewire\Admin\Structure;
use Packages\Education\Http\Middleware\EnsureEducationEnabled;

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess', EnsureEducationEnabled::class])
    ->prefix('admin/education')
    ->name('admin.education.')
    ->group(function () {
        Route::get('/', Dashboard::class)->name('dashboard');
        Route::get('/categories', Categories::class)->name('categories');
        Route::get('/courses', Courses::class)->name('courses');
        Route::get('/courses/{course}', Structure::class)->name('courses.structure');
        Route::get('/modules', Modules::class)->name('modules');
        Route::get('/videos', Videos::class)->name('videos');
        Route::get('/access', AccessManager::class)->name('access');
        Route::get('/reports', Reports::class)->name('reports');
    });
