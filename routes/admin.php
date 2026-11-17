<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\QuotePdfController;
use App\Http\Controllers\PaymentController;
use App\Livewire\Admin\ActivityLogs\ActivityLogList;
use App\Livewire\Admin\Catalog\AttributeList;
use App\Livewire\Admin\Catalog\BundleQuestionManager;
use App\Livewire\Admin\Catalog\CategoryList;
use App\Livewire\Admin\Catalog\DependencyRuleList;
use App\Livewire\Admin\Catalog\DiscountList;
use App\Livewire\Admin\Catalog\PackageList;
use App\Livewire\Admin\Catalog\PriceHistoryList;
use App\Livewire\Admin\Catalog\PriceListManager;
use App\Livewire\Admin\Catalog\PricingPlanManager;
use App\Livewire\Admin\Catalog\ProductList;
use App\Livewire\Admin\Catalog\TaxRateList;
use App\Livewire\Admin\Consultation\CalendarManager;
use App\Livewire\Admin\Consultation\ConsultationSettingsManager;
use App\Livewire\Admin\Consultation\Dashboard as ConsultationDashboard;
use App\Livewire\Admin\Consultation\PricingRuleManager;
use App\Livewire\Admin\Consultation\Reports as ConsultationReports;
use App\Livewire\Admin\Consultation\ReservationDetail;
use App\Livewire\Admin\Consultation\ReservationList;
use App\Livewire\Admin\Consultation\ScheduleManager;
use App\Livewire\Admin\Consultation\TopicManager;
use App\Livewire\Admin\Consultation\TypeManager;
use App\Livewire\Admin\Crm\CustomerDetail;
use App\Livewire\Admin\Crm\CustomerList;
use App\Livewire\Admin\Crm\LeadList;
use App\Livewire\Admin\Crm\OrderDetail;
use App\Livewire\Admin\Crm\OrderList;
use App\Livewire\Admin\Crm\PaymentList;
use App\Livewire\Admin\Crm\QuoteDetail;
use App\Livewire\Admin\Crm\QuoteList;
use App\Livewire\Admin\Menus\MenuManager;
use App\Livewire\Admin\Profile\AdminProfile;
use App\Livewire\Admin\Reports\AdminReports;
use App\Livewire\Admin\Roles\RoleAccessManager;
use App\Livewire\Admin\Roles\RoleList;
use App\Livewire\Admin\Settings\SiteSettings;
use App\Livewire\Admin\Users\CreateUser;
use App\Livewire\Admin\Users\EditUser;
use App\Livewire\Admin\Users\UsersList;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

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

        Route::get('/menus', MenuManager::class)->name('admin.menus');

        Route::get('/activity-logs', ActivityLogList::class)->name('admin.activity-logs');

        Route::prefix('catalog')->name('catalog.')->group(function () {
            Route::get('/categories', CategoryList::class)->name('categories');
            Route::get('/products', ProductList::class)->name('products');
            Route::get('/attributes', AttributeList::class)->name('attributes');
            Route::get('/packages', PackageList::class)->name('packages');
            Route::get('/dependencies', DependencyRuleList::class)->name('dependencies');
            Route::get('/prices', PriceListManager::class)->name('prices');
            Route::get('/discounts', DiscountList::class)->name('discounts');
            Route::get('/tax-rates', TaxRateList::class)->name('tax-rates');
            Route::get('/price-history', PriceHistoryList::class)->name('price-history');
            Route::get('/pricing-plans', PricingPlanManager::class)->name('pricing-plans');
            Route::get('/bundle-questions', BundleQuestionManager::class)->name('bundle-questions');
        });

        Route::prefix('crm')->name('admin.crm.')->group(function () {
            Route::get('/customers', CustomerList::class)->name('customers');
            Route::get('/customers/create', CustomerList::class)->name('customers.create');
            Route::get('/customers/{customer}', CustomerDetail::class)->name('customers.show');
            Route::get('/leads', LeadList::class)->name('leads');
            Route::get('/quotes', QuoteList::class)->name('quotes');
            Route::get('/quotes/{quote}', QuoteDetail::class)->name('quotes.show');
            Route::get('/quotes/{quote}/pdf', QuotePdfController::class)->name('quotes.pdf');
            Route::get('/orders', OrderList::class)->name('orders');
            Route::get('/orders/{order}', OrderDetail::class)->name('orders.show');
            Route::get('/payments', PaymentList::class)->name('payments');
        });

        // ===== ماژول مشاوره =====
        Route::prefix('consultation')->name('consultation.admin.')->group(function () {
            Route::get('/dashboard', ConsultationDashboard::class)->name('dashboard');
            Route::get('/reservations', ReservationList::class)->name('reservations');
            Route::get('/reservations/{reservation}', ReservationDetail::class)->name('reservations.show');
            Route::get('/calendar', CalendarManager::class)->name('calendar');
            Route::get('/topics', TopicManager::class)->name('topics');
            Route::get('/types', TypeManager::class)->name('types');
            Route::get('/pricing', PricingRuleManager::class)->name('pricing');
            Route::get('/schedule', ScheduleManager::class)->name('schedule');
            Route::get('/reports', ConsultationReports::class)->name('reports');
            Route::get('/settings', ConsultationSettingsManager::class)->name('settings');
        });
    });

// مسیر قدیمی /admin/setting — ریدایرکت به /admin/settings
Route::redirect('/setting', '/admin/settings');

// ===== درگاه پرداخت — خارج از گروه web (بدون CSRF)؛ احراز با امضای درگاه =====
Route::post('/payment/initiate/{order}', [PaymentController::class, 'initiate'])
    ->name('payment.initiate')
    ->middleware(['throttle:10,1', SubstituteBindings::class]);

Route::post('/payment/callback', [PaymentController::class, 'callback'])
    ->name('payment.callback')
    ->middleware(SubstituteBindings::class);
