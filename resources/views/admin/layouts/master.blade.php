@php
    use App\Helpers\SettingsHelper;
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @if(SettingsHelper::get('favicon') && \Illuminate\Support\Facades\Storage::disk('public')->exists(SettingsHelper::get('favicon')))
        <link rel="icon" type="image/x-icon" href="{{ \Illuminate\Support\Facades\Storage::url(SettingsHelper::get('favicon')) }}">
    @else
        <link rel="icon" type="image/x-icon" href="{{ asset('img/logo/logo11.png') }}">
    @endif

    <link rel="stylesheet" href="{{ asset('admin/css/bootstrap.min.css') }}">
    @include('partials.fontawesome')
    {{-- استایل صفحات داخلی قدیمی (فرم‌ها، سوییچ‌ها، ماتریس دسترسی) — قبل از Design System تا بازنویسی شود --}}
    <link rel="stylesheet" href="{{ asset('admin/style.css') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>@yield('title', SettingsHelper::get('site_title', 'پنل مدیریت'))</title>
    @stack('styles')
    <livewire:styles />

    <style>
        /* فونت پایه پنل — همیشه Vazirmatn */
        body, .dashboard-content-box {
            font-family: 'Vazirmatn', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        }
        .dashboard-content-box { direction: rtl; text-align: right; }
        .dashboard-content-box input,
        .dashboard-content-box textarea,
        .dashboard-content-box select { text-align: right; direction: rtl; }
        .dashboard-content-box select { padding: 0.5rem 0.85rem; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="kp-admin-body" dir="rtl">

<x-Admin.SideBar>
    @if (isset($slot) && trim($slot->toHtml()) !== '')
        {{ $slot }}
    @else
        @yield('content')
    @endif
</x-Admin.SideBar>

@stack('scripts')
<livewire:scripts />

{{-- جلوگیری از پرش سایدبار قبل از اجرای Alpine (حالت ذخیره‌شده) --}}
<script>
    (function () {
        try {
            if (localStorage.getItem('kp-sidebar-collapsed') === '1' && window.innerWidth >= 1024) {
                document.addEventListener('DOMContentLoaded', function () {
                    var shell = document.getElementById('kp-shell');
                    if (shell) { shell.classList.add('is-collapsed'); }
                });
            }
        } catch (e) { /* localStorage در دسترس نیست */ }
    })();
</script>
</body>
</html>
