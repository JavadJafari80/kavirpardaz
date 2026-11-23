@php
    use App\Helpers\FormatHelper;
    use App\Helpers\SettingsHelper;

    $authUser = auth()->user();
    $unreadNotifications = \App\Models\UserNotification::query()
        ->where('user_id', $authUser->id)
        ->where('is_read', false)
        ->count();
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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>@yield('title', 'پنل کاربری') | {{ SettingsHelper::get('site_title', 'کویر پرداز ارگ') }}</title>
    @stack('styles')
    <livewire:styles />
    <style>
        body { font-family: 'Vazirmatn', ui-sans-serif, system-ui, sans-serif; background: #F7F8F5; color: #202923; overflow-x: hidden; }
        .acc-layout { min-height: 100vh; }
        .acc-sidebar {
            position: fixed; top: 0; bottom: 0; right: 0; z-index: 60;
            width: 240px; background: #fff; border-left: 1px solid #E6EBE7;
            display: flex; flex-direction: column; transition: width .25s ease, transform .3s ease;
        }
        .acc-sidebar__brand { display: flex; align-items: center; gap: 10px; padding: 14px 18px; border-bottom: 1px solid #E6EBE7; }
        .acc-sidebar__brand img { max-height: 34px; }
        .acc-sidebar__brand .name { font-size: 13.5px; font-weight: 800; color: #123D32; line-height: 1.4; }
        .acc-sidebar__brand .sub { font-size: 10px; color: #758078; }
        .acc-nav { flex: 1; overflow-y: auto; padding: 10px; }
        .acc-nav a {
            display: flex; align-items: center; gap: 10px; padding: 9.5px 12px; border-radius: 9px;
            color: #4C5750; font-size: 13px; font-weight: 600; text-decoration: none; margin-bottom: 2px;
            transition: background .15s ease, color .15s ease;
        }
        .acc-nav a i { width: 19px; text-align: center; font-size: 13px; color: #8A968F; }
        .acc-nav a:hover { background: #F1F5F2; color: #1D5948; }
        .acc-nav a.is-active { background: #1D5948; color: #fff; }
        .acc-nav a.is-active i { color: #E2C778; }
        .acc-nav a .badge-dot { margin-right: auto; background: #B84B42; color: #fff; font-size: 9.5px; font-weight: 700; border-radius: 99px; padding: 1px 7px; }
        .acc-nav__sep { font-size: 10px; color: #9AA69D; padding: 12px 12px 6px; font-weight: 700; }
        .acc-topbar {
            position: sticky; top: 0; z-index: 50; height: 60px;
            background: rgba(255,255,255,.95); backdrop-filter: blur(8px);
            border-bottom: 1px solid #E6EBE7; display: flex; align-items: center; justify-content: space-between;
            padding: 0 22px;
        }
        .acc-topbar__user { display: flex; align-items: center; gap: 10px; }
        .acc-avatar { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 9px; background: #DCE9E3; color: #123D32; font-weight: 800; font-size: 12.5px; }
        .acc-avatar img { width: 100%; height: 100%; object-fit: cover; border-radius: 9px; }
        .acc-burger { display: none; place-items: center; width: 36px; height: 36px; border: 1px solid #E6EBE7; border-radius: 9px; background: #fff; color: #202923; cursor: pointer; }
        .acc-overlay { display: none; position: fixed; inset: 0; z-index: 55; background: rgba(18,61,50,.45); }
        .acc-content { margin-right: 240px; min-height: calc(100vh - 60px); }
        .acc-main { padding: 22px 24px 40px; max-width: 1200px; margin: 0 auto; }
        @media (max-width: 991.98px) {
            .acc-burger { display: grid; }
            .acc-sidebar { transform: translateX(100%); box-shadow: -20px 0 60px rgba(18,61,50,.2); }
            .acc-layout.is-mobile-open .acc-sidebar { transform: translateX(0); }
            .acc-layout.is-mobile-open .acc-overlay { display: block; }
            .acc-content { margin-right: 0; }
            .acc-main { padding: 16px 14px 30px; }
        }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body>
<div class="acc-layout" x-data="{ mobileOpen: false }" :class="mobileOpen ? 'is-mobile-open' : ''">

    {{-- نوار کناری --}}
    <aside class="acc-sidebar">
        <a href="{{ route('home') }}" class="acc-sidebar__brand">
            @if(SettingsHelper::get('logo_main') && Storage::disk('public')->exists(SettingsHelper::get('logo_main')))
                <img src="{{ Storage::url(SettingsHelper::get('logo_main')) }}" alt="لوگو">
            @else
                <span class="d-inline-grid align-items-center justify-content-center" style="width:36px;height:36px;border-radius:10px;background:#123D32;color:#E2C778;font-weight:800;">ک</span>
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
            <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                <button type="button" class="acc-burger" @click="mobileOpen = true" aria-label="منو">
                    <i class="fas fa-bars"></i>
                </button>
                <div style="min-width:0;">
                    <div style="font-size:10.5px;color:#758078;">{{ \App\Helpers\FormatHelper::faDateLong(now()) }}</div>
                    <div style="font-size:14px;font-weight:800;color:#202923;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">@yield('page_title', 'پنل کاربری')</div>
                </div>
            </div>
            <div class="acc-topbar__user">
                <a href="{{ route('account.notifications') }}" style="position:relative;display:grid;place-items:center;width:36px;height:36px;border:1px solid #E6EBE7;border-radius:9px;background:#fff;color:#758078;text-decoration:none;">
                    <i class="far fa-bell"></i>
                    @if($unreadNotifications > 0)
                        <span style="position:absolute;top:5px;inset-inline-start:5px;min-width:15px;height:15px;border-radius:99px;background:#B84B42;color:#fff;font-size:9px;font-weight:700;display:grid;place-items:center;padding:0 3px;">{{ \App\Helpers\FormatHelper::faNum(min($unreadNotifications, 9)) }}{{ $unreadNotifications > 9 ? '+' : '' }}</span>
                    @endif
                </a>
                <span class="acc-avatar">{{ \App\Helpers\FormatHelper::initialLetter($authUser->name) }}</span>
                <span style="font-size:12.5px;font-weight:700;">{{ $authUser->name }}</span>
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

@stack('scripts')
<livewire:scripts />
</body>
</html>
