<?php

use Illuminate\Support\Facades\Route;
use Packages\Education\Http\Controllers\AttachmentController;
use Packages\Education\Http\Controllers\DownloadController;
use Packages\Education\Http\Controllers\MediaController;
use Packages\Education\Http\Livewire\Account\Library;
use Packages\Education\Http\Livewire\Public\Catalog;
use Packages\Education\Http\Livewire\Public\CoursePage;
use Packages\Education\Http\Livewire\Public\ModulePage;
use Packages\Education\Http\Livewire\Public\Player;
use Packages\Education\Http\Livewire\Public\VideoPage;
use Packages\Education\Http\Middleware\EnsureEducationEnabled;

Route::middleware(['web', EnsureEducationEnabled::class])->group(function () {
    Route::get('/education-assets/education.css', function () {
        $path = dirname(__DIR__).'/resources/assets/css/education.css';
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    })->name('education.assets.css');

    Route::prefix('education')->name('education.')->group(function () {
        Route::get('/', Catalog::class)->name('index');
        Route::get('/courses/{course:slug}', CoursePage::class)->name('courses.show');
        Route::get('/courses/{course:slug}/modules/{moduleSlug}', ModulePage::class)->name('modules.show');
        Route::get('/videos/{video:slug}', VideoPage::class)->name('videos.show');
        Route::get('/videos/{video:slug}/watch', Player::class)->name('videos.watch');
        Route::get('/media/{video}', MediaController::class)->middleware(['signed', 'throttle:60,1'])->name('media');
        Route::get('/download/{video}', DownloadController::class)->middleware(['auth', 'signed', 'throttle:20,1'])->name('download');
        Route::get('/attachments/{attachment}', AttachmentController::class)->middleware(['auth', 'signed', 'throttle:20,1'])->name('attachments.download');
    });
});

Route::middleware(['web', 'auth', EnsureEducationEnabled::class])
    ->prefix('account/education')
    ->group(function () {
        Route::get('/', Library::class)->name('education.account');
        Route::get('/courses', Library::class)->name('education.account.courses');
        Route::get('/videos', Library::class)->name('education.account.videos');
        Route::get('/progress', Library::class)->name('education.account.progress');
    });
