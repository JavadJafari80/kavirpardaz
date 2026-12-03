<?php

use Illuminate\Support\Facades\Route;
use Packages\Articles\Http\Controllers\ArticleController;

Route::middleware('web')->group(function () {
    Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('/articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');
});
