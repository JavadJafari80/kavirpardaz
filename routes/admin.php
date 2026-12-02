<?php

use App\Http\Controllers\Admin\ArticleMediaUploadController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\QuotePdfController;
use App\Http\Controllers\Admin\SoftwareDocumentPreviewController;
use App\Http\Controllers\PaymentController;
use App\Livewire\Admin\About\AboutPageManager;
use App\Livewire\Admin\Articles\ArticleForm;
use App\Livewire\Admin\Articles\ArticleList;
use App\Livewire\Admin\Articles\CategoryList as ArticleCategoryList;
use App\Livewire\Admin\Articles\TagList as ArticleTagList;
use App\Livewire\Admin\Settings\SoftwareDocumentSettings;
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
use App\Livewire\Admin\Catalog\RahkaranPageManager;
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
use App\Livewire\Admin\Store\AttributeList as StoreAttributeList;
use App\Livewire\Admin\Store\BrandList as StoreBrandList;
use App\Livewire\Admin\Store\CategoryList as StoreCategoryList;
use App\Livewire\Admin\Store\CouponManager as StoreCouponManager;
use App\Livewire\Admin\Store\Dashboard as StoreDashboard;
use App\Livewire\Admin\Store\InventoryManager as StoreInventoryManager;
use App\Livewire\Admin\Store\OrderList as StoreOrderList;
use App\Livewire\Admin\Store\ProductForm as StoreProductForm;
use App\Livewire\Admin\Store\ProductList as StoreProductList;
use App\Livewire\Admin\Store\ReviewList as StoreReviewList;
use App\Livewire\Admin\Store\ShippingMethodManager as StoreShippingMethodManager;
use App\Livewire\Admin\Store\ShopSettings as StoreShopSettings;
use App\Http\Controllers\Store\StorePaymentController;
use App\Livewire\Admin\Crm\CustomerDetail;
use App\Livewire\Admin\Crm\CustomerList;
use App\Livewire\Admin\Crm\LeadList;
use App\Livewire\Admin\Crm\OrderDetail;
use App\Livewire\Admin\Crm\OrderList;
use App\Livewire\Admin\Crm\PaymentList;
use App\Livewire\Admin\Crm\QuoteDetail;
use App\Livewire\Admin\Crm\QuoteList;
use App\Livewire\Admin\Crm\WalletDetail;
use App\Livewire\Admin\Crm\WalletList;
use App\Livewire\Admin\PhoneQuotes\PhoneQuoteCreate;
use App\Livewire\Admin\PhoneQuotes\PhoneQuoteDiscountGate;
use App\Livewire\Admin\PhoneQuotes\PhoneQuoteList;
use App\Livewire\Admin\PhoneQuotes\PhoneQuoteShow;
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

        Route::get('/menus', MenuManager::class)->name('admin.menus');
        Route::get('/about-page', AboutPageManager::class)->name('admin.about-page');

        Route::get('/activity-logs', ActivityLogList::class)->name('admin.activity-logs');

        Route::prefix('catalog')->name('catalog.')->group(function () {
            Route::get('/categories', CategoryList::class)->name('categories');
            Route::get('/products', ProductList::class)->name('products');
            Route::get('/rahkaran-pages/{variant?}', RahkaranPageManager::class)->name('rahkaran-pages');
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
            Route::get('/wallets', WalletList::class)->name('wallets');
            Route::get('/wallets/{wallet}', WalletDetail::class)->name('wallets.show');
        });

        // ===== پیش‌فاکتور تلفنی نرم‌افزار (سپیدار/دشت) =====
        Route::prefix('phone-quotes')->name('admin.phone-quotes.')->group(function () {
            Route::get('/', PhoneQuoteList::class)->name('index');
            Route::get('/create', PhoneQuoteCreate::class)->name('create');
            Route::get('/discount', PhoneQuoteDiscountGate::class)->name('discount');
            Route::get('/{quote}', PhoneQuoteShow::class)->name('show');
        });

        // ===== مقالات و اخبار =====
        Route::prefix('articles')->name('admin.articles.')->group(function () {
            Route::get('/', ArticleList::class)->name('index');
            Route::get('/create', ArticleForm::class)->name('create');
            Route::get('/categories', ArticleCategoryList::class)->name('categories');
            Route::get('/tags', ArticleTagList::class)->name('tags');
            Route::post('/media', ArticleMediaUploadController::class)->name('media.upload');
            Route::get('/{article}/edit', ArticleForm::class)->name('edit');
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

        // ===== فروشگاه سخت‌افزار مستقل (store_*) =====
        Route::prefix('store')->name('store.')->group(function () {
            Route::get('/dashboard', StoreDashboard::class)->name('dashboard');
            Route::get('/products', StoreProductList::class)->name('products');
            Route::get('/products/create', StoreProductForm::class)->name('products.create');
            Route::get('/products/{storeProduct}/edit', StoreProductForm::class)->name('products.edit');
            Route::get('/categories', StoreCategoryList::class)->name('categories');
            Route::get('/attributes', StoreAttributeList::class)->name('attributes');
            Route::get('/brands', StoreBrandList::class)->name('brands');
            Route::get('/orders', StoreOrderList::class)->name('orders');
            Route::get('/inventory', StoreInventoryManager::class)->name('inventory');
            Route::get('/reviews', StoreReviewList::class)->name('reviews');
            Route::get('/coupons', StoreCouponManager::class)->name('coupons');
            Route::get('/shipping-methods', StoreShippingMethodManager::class)->name('shipping-methods');
            Route::get('/settings', StoreShopSettings::class)->name('settings');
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

// Store initiate: tracking pair + web/CSRF (parity with software payment.initiate).
Route::post('/store/payment/initiate/{orderNumber}/{trackingCode}', [StorePaymentController::class, 'initiate'])
    ->name('store.payment.initiate')
    ->middleware(['web', 'throttle:10,1']);

Route::post('/store/payment/callback', [StorePaymentController::class, 'callback'])
    ->name('store.payment.callback')
    ->middleware(SubstituteBindings::class);

// Bound by transaction_reference (see StorePayment::getRouteKeyName), not sequential id.
Route::get('/store/payment/return/{storePayment}', [StorePaymentController::class, 'returnFromGateway'])
    ->name('store.payment.return')
    ->middleware(['web', SubstituteBindings::class]);
