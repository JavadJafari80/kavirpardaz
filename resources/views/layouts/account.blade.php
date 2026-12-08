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
<div class="acc-layout" x-data="{ mobileOpen: false }" :class="mobileOpen ? 'is-mobile-open' : ''">

    {{-- نوار کناری --}}
    <aside class="acc-sidebar">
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

        <nav class="acc-nav" aria-label="منوی پنل کاربری">
            <a href="{{ route('account.dashboard') }}" class="{{ request()->routeIs('account.dashboard') ? 'is-active' : '' }}">
                <i class="fas fa-house"></i> داشبورد
            </a>
            <a href="{{ route('account.orders') }}" class="{{ request()->routeIs('account.orders*') ? 'is-active' : '' }}">
                <i class="fas fa-cart-shopping"></i> سفارش‌های من
            </a>
            <a href="{{ route('account.store-orders') }}" class="{{ request()->routeIs('account.store-orders') ? 'is-active' : '' }}">
                <i class="fas fa-microchip"></i> سفارش‌های سخت‌افزار
            </a>
            <a href="{{ route('account.wishlist') }}" class="{{ request()->routeIs('account.wishlist') ? 'is-active' : '' }}">
                <i class="far fa-heart"></i> علاقه‌مندی سخت‌افزار
            </a>
            <a href="{{ route('account.consultations') }}" class="{{ request()->routeIs('account.consultations*') ? 'is-active' : '' }}">
                <i class="far fa-calendar-check"></i> جلسات مشاوره من
            </a>
            <a href="{{ route('account.payments') }}" class="{{ request()->routeIs('account.payments') ? 'is-active' : '' }}">
                <i class="fas fa-credit-card"></i> پرداخت‌ها و تراکنش‌ها
            </a>
            <a href="{{ route('account.wallet') }}" class="{{ request()->routeIs('account.wallet*') ? 'is-active' : '' }}">
                <i class="fas fa-wallet"></i> کیف پول من
            </a>
            <a href="{{ route('account.invoices') }}" class="{{ request()->routeIs('account.invoices*') ? 'is-active' : '' }}">
                <i class="far fa-file-lines"></i> پیش‌فاکتورها
            </a>
            <a href="{{ route('account.notifications') }}" class="{{ request()->routeIs('account.notifications') ? 'is-active' : '' }}">
                <i class="far fa-bell"></i> اعلان‌ها
                @if($unreadNotifications > 0)
                    <span class="badge-dot">{{ FormatHelper::faNum(min($unreadNotifications, 9)) }}{{ $unreadNotifications > 9 ? '+' : '' }}</span>
                @endif
            </a>
            <a href="{{ route('account.profile') }}" class="{{ request()->routeIs('account.profile') ? 'is-active' : '' }}">
                <i class="far fa-id-badge"></i> اطلاعات حساب
            </a>
            <a href="{{ route('account.support') }}" class="{{ request()->routeIs('account.support') ? 'is-active' : '' }}">
                <i class="far fa-circle-question"></i> پشتیبانی و درخواست‌ها
            </a>
            <div class="acc-nav__sep">سایت</div>
            <a href="{{ route('consultation.booking') }}">
                <i class="far fa-calendar-plus"></i> رزرو جلسه مشاوره
            </a>
            <a href="{{ route('shop.index') }}">
                <i class="fas fa-microchip"></i> سخت‌افزار
            </a>
            <a href="{{ route('home') }}">
                <i class="fas fa-laptop-code"></i> مشاهده نرم‌افزارها
            </a>
            <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('acc-logout-form').submit();">
                <i class="fas fa-arrow-right-from-bracket"></i> خروج از حساب
            </a>
            <form id="acc-logout-form" action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
        </nav>
    </aside>

    <div class="acc-overlay" @click="mobileOpen = false"></div>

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
<livewire:scripts />
</body>
</html>