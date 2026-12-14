@php
    use App\Helpers\FormatHelper;
    use Packages\Settings\Helpers\SettingsHelper;

    $authUser = auth()->user();
    $unreadNotifications = \App\Models\UserNotification::query()
        ->where('user_id', $authUser->id)
        ->where('is_read', false)
        ->count();

    $accountPageTitles = [
        'account.dashboard' => 'داشبورد',
        'account.orders' => 'سفارش‌های من',
        'account.orders.show' => 'جزئیات سفارش',
        'account.store-orders' => 'سفارش‌های سخت‌افزار',
        'account.wishlist' => 'علاقه‌مندی سخت‌افزار',
        'account.consultations' => 'جلسات مشاوره من',
        'account.consultations.show' => 'جزئیات مشاوره',
        'account.payments' => 'پرداخت‌ها و تراکنش‌ها',
        'account.wallet' => 'کیف پول من',
        'account.wallet.charge' => 'شارژ کیف پول',
        'account.invoices' => 'پیش‌فاکتورها',
        'account.invoices.show' => 'جزئیات پیش‌فاکتور',
        'account.notifications' => 'اعلان‌ها',
        'account.profile' => 'اطلاعات حساب',
        'account.support' => 'پشتیبانی و درخواست‌ها',
        'education.account' => 'آموزش‌های من',
        'education.account.courses' => 'دوره‌های من',
        'education.account.videos' => 'ویدئوهای من',
        'education.account.progress' => 'ادامه تماشا',
    ];
    $resolvedPageTitle = 'پنل کاربری';
    foreach ($accountPageTitles as $routeName => $label) {
        if (request()->routeIs($routeName)) {
            $resolvedPageTitle = $label;
            break;
        }
    }
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    @if(SettingsHelper::get('favicon') && \Illuminate\Support\Facades\Storage::disk('public')->exists(SettingsHelper::get('favicon')))
        <link rel="icon" type="image/x-icon" href="{{ \Illuminate\Support\Facades\Storage::url(SettingsHelper::get('favicon')) }}">
    @else
        <link rel="icon" type="image/x-icon" href="{{ asset('img/logo/logo11.png') }}">
    @endif

    <link rel="stylesheet" href="{{ asset('admin/css/bootstrap.min.css') }}">
    @include('partials.fontawesome')
    @vite(['resources/css/app.css', 'resources/css/public/sgkara.css', 'resources/css/account-panel.css', 'resources/css/public/app-shell.css'])
    <title>@yield('title', 'پنل کاربری') | {{ SettingsHelper::get('site_title', 'کویر پرداز ارگ') }}</title>
    @stack('styles')
    <livewire:styles />
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="acc-body kpa-app kpa-root">
@php
    $appHeaderTitle = trim($__env->yieldContent('page_title'));
    if ($appHeaderTitle === '' || $appHeaderTitle === 'پنل کاربری') {
        $appHeaderTitle = $resolvedPageTitle;
    }
@endphp
<div class="lg:hidden">
    <x-public.app.header :title="$appHeaderTitle" />
</div>
<div
    class="acc-layout"
    x-data="{ mobileOpen: false }"
    :class="mobileOpen ? 'is-mobile-open' : ''"
    @acc-nav-close.window="mobileOpen = false"
    @keydown.escape.window="mobileOpen = false"
>

    {{-- نوار کناری --}}
    <aside class="acc-sidebar" id="acc-sidebar">
        <div class="acc-sidebar__head">
            <a href="{{ route('home') }}" class="acc-sidebar__brand">
                @if(SettingsHelper::get('logo_main') && Storage::disk('public')->exists(SettingsHelper::get('logo_main')))
                    <img src="{{ Storage::url(SettingsHelper::get('logo_main')) }}" alt="لوگو">
                @else
                    <span class="acc-brand-fallback">ک</span>
                @endif
                <span>
                    <span class="name d-block">{{ SettingsHelper::get('site_title', 'کویر پرداز ارگ') }}</span>
                    <span class="sub">پنل کاربری</span>
                </span>
            </a>
            <button type="button" class="acc-sidebar__close" @click="mobileOpen = false" aria-label="بستن منو">
                <i class="fas fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <x-account.sidebar-nav :unread-notifications="$unreadNotifications" />
    </aside>

    <div class="acc-overlay" @click="mobileOpen = false" aria-hidden="true"></div>

    {{-- محتوا --}}
    <div class="acc-content">
        <header class="acc-topbar">
            <div class="acc-topbar__lead">
                <button type="button" class="acc-burger" @click="mobileOpen = true" aria-label="منو">
                    <i class="fas fa-bars"></i>
                </button>
                <div style="min-width:0;">
                    <div class="acc-topbar__date">{{ \App\Helpers\FormatHelper::faDateLong(now()) }}</div>
                    <div class="acc-topbar__title">{{ trim($__env->yieldContent('page_title')) !== '' && trim($__env->yieldContent('page_title')) !== 'پنل کاربری' ? trim($__env->yieldContent('page_title')) : $resolvedPageTitle }}</div>
                </div>
            </div>
            <div class="acc-topbar__user">
                <span class="acc-topbar__name">{{ $authUser->name }}</span>
                <span class="acc-avatar" aria-hidden="true">{{ \App\Helpers\FormatHelper::initialLetter($authUser->name) }}</span>
                <a href="{{ route('account.notifications') }}" class="acc-topbar__bell" aria-label="اعلان‌ها">
                    <i class="far fa-bell" aria-hidden="true"></i>
                    @if($unreadNotifications > 0)
                        <span class="acc-topbar__bell-dot">{{ \App\Helpers\FormatHelper::faNum(min($unreadNotifications, 9)) }}{{ $unreadNotifications > 9 ? '+' : '' }}</span>
                    @endif
                </a>
            </div>
        </header>

        <main class="acc-main">
            @if (isset($slot) && trim($slot->toHtml()) !== '')
                {{ $slot }}
            @else
                @yield('content')
            @endif
        </main>
    </div>
</div>

<x-public.app.bottom-nav />

@stack('scripts')
@include('partials.logout-script')
<livewire:scripts />
</body>
</html>