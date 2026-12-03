<?php

use Illuminate\Support\Facades\Route;
use Packages\Articles\Http\Controllers\ArticleMediaUploadController;
use Packages\Articles\Http\Livewire\ArticleForm;
use Packages\Articles\Http\Livewire\ArticleList;
use Packages\Articles\Http\Livewire\CategoryList;
use Packages\Articles\Http\Livewire\TagList;

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess'])
    ->prefix('admin')
    ->group(function () {
        Route::prefix('articles')->name('admin.articles.')->group(function () {
            Route::get('/', ArticleList::class)->name('index');
            Route::get('/create', ArticleForm::class)->name('create');
            Route::get('/categories', CategoryList::class)->name('categories');
            Route::get('/tags', TagList::class)->name('tags');
            Route::post('/media', ArticleMediaUploadController::class)->name('media.upload');
            Route::get('/{article}/edit', ArticleForm::class)->name('edit');
        });
    });
