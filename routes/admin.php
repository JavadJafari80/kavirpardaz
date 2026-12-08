<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SitemapDownloadController;
use App\Http\Controllers\Admin\SoftwareDocumentPreviewController;
use App\Http\Controllers\PaymentController;
use App\Livewire\Admin\Seo\SitemapManager;
use App\Livewire\Admin\Settings\SoftwareDocumentSettings;
use App\Livewire\Admin\ActivityLogs\ActivityLogList;
use App\Livewire\Admin\Crm\PaymentList;
use App\Livewire\Admin\Crm\WalletDetail;
use App\Livewire\Admin\Crm\WalletList;
use App\Livewire\Admin\Menus\MenuManager;
use App\Livewire\Admin\Profile\AdminProfile;
use App\Livewire\Admin\Reports\AdminReports;
use App\Livewire\Admin\Roles\RoleAccessManager;
use App\Livewire\Admin\Roles\RoleList;
use App\Livewire\Admin\Settings\SiteSettings;
use App\Livewire\Admin\Settings\SmsLogList;
use App\Livewire\Admin\Settings\SmsPatternManager;
use App\Livewire\Admin\Users\CreateUser;
use App\Livewire\Admin\Users\EditUser;
use App\Livewire\Admin\Users\UsersList;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

// Staff profile: AdminMiddleware (isAdmin) + component-level abort — no subsection ACL required.
Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/profile', AdminProfile::class)->name('admin.profile');
    });

Route::middleware(['web', 'auth', 'verified', 'AdminMiddleware', 'CheckRoleAccess'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/reports', AdminReports::class)->name('admin.reports');

        Route::prefix('users')->name('admin.users.')->group(function () {
            Route::get('/', UsersList::class)->name('index');
            Route::get('/create', CreateUser::class)->name('create');
            Route::get('/{user}/edit', EditUser::class)->name('edit');
        });

        Route::prefix('roles')->name('admin.roles.')->group(function () {
            Route::get('/', RoleList::class)->name('index');
            Route::get('/access-control', RoleAccessManager::class)->name('access-control');
        });

        Route::get('/settings', SiteSettings::class)->name('admin.settings.index');
        Route::get('/settings/sms-patterns', SmsPatternManager::class)->name('admin.settings.sms-patterns');
        Route::get('/settings/sms-logs', SmsLogList::class)->name('admin.settings.sms-logs');
        Route::get('/settings/software-documents', SoftwareDocumentSettings::class)->name('admin.settings.software-documents');
        Route::get('/settings/software-documents/preview', SoftwareDocumentPreviewController::class)->name('admin.settings.software-documents.preview');

        Route::get('/sitemap', SitemapManager::class)->name('admin.sitemap');
        Route::get('/sitemap/download', SitemapDownloadController::class)->name('admin.sitemap.download');

        Route::get('/menus', MenuManager::class)->name('admin.menus');

        Route::get('/activity-logs', ActivityLogList::class)->name('admin.activity-logs');

        Route::prefix('crm')->name('admin.crm.')->group(function () {
            Route::get('/payments', PaymentList::class)->name('payments');
            Route::get('/wallets', WalletList::class)->name('wallets');
            Route::get('/wallets/{wallet}', WalletDetail::class)->name('wallets.show');
        });
    });

// مسیر قدیمی /admin/setting — ریدایرکت به /admin/settings
Route::redirect('/setting', '/admin/settings');
Route::redirect('/admin/hardware/{any?}', '/admin/store/dashboard')->where('any', '.*');

// Initiate requires unguessable orderNumber+trackingCode and runs under web (CSRF).
Route::post('/payment/initiate/{orderNumber}/{trackingCode}', [PaymentController::class, 'initiate'])
    ->name('payment.initiate')
    ->middleware(['web', 'throttle:10,1']);

// Callback stays outside web CSRF; authenticity is gateway verify/signature.
Route::post('/payment/callback', [PaymentController::class, 'callback'])
    ->name('payment.callback')
    ->middleware(SubstituteBindings::class);
