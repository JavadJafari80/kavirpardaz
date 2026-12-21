<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'پنل بازاریاب') | کویر پرداز ارگ</title>
    @include('partials.fontawesome')
    @vite(['resources/css/app.css', 'resources/css/public/sgkara.css', 'resources/js/powergrid.js', 'resources/css/public/marketer-panel.css'])
    @include('partials.jalali-picker-assets')
    <script src="{{ asset('js/kp-amount-input.js') }}?v=2"></script>
    @livewireStyles
</head>
<body class="kpa-marketer-body">
@php
    $marketer = auth()->user();
    $marketerName = trim(($marketer->name ?? '').' '.($marketer->last_name ?? ''));
@endphp
<div class="kpa-marketer-shell">
    <aside class="kpa-marketer-nav" aria-label="منوی پنل بازاریاب">
        <a href="{{ route('marketer.dashboard') }}" class="kpa-marketer-brand">
            <strong>پنل بازاریاب</strong>
            <span>کویر پرداز ارگ</span>
        </a>
        <nav>
            <a href="{{ route('marketer.dashboard') }}" class="{{ request()->routeIs('marketer.dashboard') ? 'is-active' : '' }}" title="داشبورد">
                <i class="fas fa-chart-pie" aria-hidden="true"></i><span>داشبورد</span>
            </a>
            <a href="{{ route('marketer.customers') }}" class="{{ request()->routeIs('marketer.customers*', 'marketer.negotiations*') ? 'is-active' : '' }}" title="مذاکره‌ها">
                <i class="fas fa-handshake" aria-hidden="true"></i><span>مذاکره‌ها</span>
            </a>
            <a href="{{ route('marketer.orders') }}" class="{{ request()->routeIs('marketer.orders*') ? 'is-active' : '' }}" title="سفارش‌های من">
                <i class="fas fa-file-invoice" aria-hidden="true"></i><span>سفارش‌های من</span>
            </a>
            <a href="{{ route('marketer.wallet') }}" class="{{ request()->routeIs('marketer.wallet') ? 'is-active' : '' }}" title="کیف پول">
                <i class="fas fa-wallet" aria-hidden="true"></i><span>کیف پول</span>
            </a>
            <a href="{{ route('marketer.payouts') }}" class="{{ request()->routeIs('marketer.payouts*') ? 'is-active' : '' }}" title="درخواست تسویه">
                <i class="fas fa-money-check-alt" aria-hidden="true"></i><span>درخواست تسویه</span>
            </a>
            <a href="{{ route('marketer.transactions') }}" class="{{ request()->routeIs('marketer.transactions') ? 'is-active' : '' }}" title="تاریخچه تراکنش‌ها">
                <i class="fas fa-list" aria-hidden="true"></i><span>تاریخچه تراکنش‌ها</span>
            </a>
            <a href="{{ route('marketer.profile') }}" class="{{ request()->routeIs('marketer.profile') ? 'is-active' : '' }}" title="پروفایل">
                <i class="fas fa-user" aria-hidden="true"></i><span>پروفایل</span>
            </a>
        </nav>
        <div class="kpa-marketer-nav__foot">
            <a href="{{ route('home') }}" title="بازگشت به سایت"><i class="fas fa-arrow-right" aria-hidden="true"></i><span>بازگشت به سایت</span></a>
            <form method="POST" action="{{ route('logout') }}" data-kp-logout>@csrf<button type="submit" title="خروج"><i class="fas fa-sign-out-alt" aria-hidden="true"></i><span>خروج</span></button></form>
        </div>
    </aside>

    <div class="kpa-marketer-column">
        <header class="kpa-marketer-top">
            <div>
                <p class="kpa-marketer-top__kicker">پنل بازاریاب</p>
                <p class="kpa-marketer-top__name">{{ $marketerName !== '' ? $marketerName : 'بازاریاب' }}</p>
            </div>
            <div class="kpa-marketer-top__actions">
                <a href="{{ route('marketer.profile') }}" class="kpa-marketer-iconbtn" title="پروفایل">پروفایل</a>
                <form method="POST" action="{{ route('logout') }}" data-kp-logout>@csrf<button type="submit" class="kpa-marketer-iconbtn">خروج</button></form>
            </div>
        </header>
        <main class="kpa-marketer-main">
            @if (session('success'))
                <div class="kpa-marketer-alert" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="kpa-marketer-alert is-error" role="alert">{{ session('error') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>

<input type="checkbox" id="kpa-marketer-more" class="kpa-marketer-more-toggle">
<nav class="kpa-marketer-tabbar" aria-label="ناوبری موبایل">
    <a href="{{ route('marketer.dashboard') }}" class="{{ request()->routeIs('marketer.dashboard') ? 'is-active' : '' }}">
        <i class="fas fa-chart-pie" aria-hidden="true"></i><span>داشبورد</span>
    </a>
    <a href="{{ route('marketer.customers') }}" class="{{ request()->routeIs('marketer.customers*', 'marketer.negotiations*') ? 'is-active' : '' }}">
        <i class="fas fa-handshake" aria-hidden="true"></i><span>مذاکره</span>
    </a>
    <a href="{{ route('marketer.orders') }}" class="{{ request()->routeIs('marketer.orders*') ? 'is-active' : '' }}">
        <i class="fas fa-file-invoice" aria-hidden="true"></i><span>سفارش</span>
    </a>
    <a href="{{ route('marketer.wallet') }}" class="{{ request()->routeIs('marketer.wallet') ? 'is-active' : '' }}">
        <i class="fas fa-wallet" aria-hidden="true"></i><span>کیف پول</span>
    </a>
    <label for="kpa-marketer-more" class="kpa-marketer-tabbar__more {{ request()->routeIs('marketer.payouts*', 'marketer.transactions', 'marketer.profile') ? 'is-active' : '' }}">
        <i class="fas fa-ellipsis-h" aria-hidden="true"></i><span>بیشتر</span>
    </label>
</nav>
<label for="kpa-marketer-more" class="kpa-marketer-sheet-backdrop" aria-hidden="true"></label>
<div class="kpa-marketer-sheet" role="dialog" aria-label="سایر بخش‌ها">
    <div class="kpa-marketer-sheet__bar"><label for="kpa-marketer-more">بستن</label></div>
    <a href="{{ route('marketer.payouts') }}">درخواست تسویه</a>
    <a href="{{ route('marketer.transactions') }}">تاریخچه تراکنش‌ها</a>
    <a href="{{ route('marketer.profile') }}">پروفایل</a>
    <a href="{{ route('home') }}">بازگشت به سایت</a>
    <form method="POST" action="{{ route('logout') }}" data-kp-logout>@csrf<button type="submit">خروج از حساب</button></form>
</div>
@include('partials.logout-script')
@livewireScripts
</body>
</html>
