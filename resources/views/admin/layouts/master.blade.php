@php
    use Packages\Settings\Helpers\SettingsHelper;
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @if(SettingsHelper::get('favicon') && \Illuminate\Support\Facades\Storage::disk('public')->exists(SettingsHelper::get('favicon')))
        <link rel="icon" type="image/x-icon" href="{{ \Illuminate\Support\Facades\Storage::url(SettingsHelper::get('favicon')) }}">
    @else
        <link rel="icon" type="image/x-icon" href="{{ asset('img/logo/logo11.png') }}">
    @endif

    <link rel="stylesheet" href="{{ asset('admin/css/bootstrap.min.css') }}">
    @include('partials.fontawesome')
    {{-- استایل صفحات داخلی قدیمی (فرم‌ها، سوییچ‌ها، ماتریس دسترسی) — قبل از Design System تا بازنویسی شود --}}
    <link rel="stylesheet" href="{{ asset('admin/style.css') }}">

    @vite(['resources/css/app.css', 'resources/css/public/sgkara.css', 'resources/js/powergrid.js'])
    <title>@yield('title', SettingsHelper::get('site_title', 'پنل مدیریت'))</title>
    @stack('styles')
    <livewire:styles />

    <style>
        /* فونت پایه پنل — همیشه SG Kara */
        body, .dashboard-content-box {
            font-family: 'SG Kara', sgkara, Tahoma, ui-sans-serif, system-ui, sans-serif;
        }
        .dashboard-content-box { direction: rtl; text-align: right; }
        .dashboard-content-box input,
        .dashboard-content-box textarea,
        .dashboard-content-box select { text-align: right; direction: rtl; }
        .dashboard-content-box select { padding: 0.5rem 0.85rem; }
        [x-cloak] { display: none !important; }

        .kp-rich-editor { width: 100%; }
        .kp-rich-editor .tox-tinymce {
            border: 1px solid #d7e0da !important;
            border-radius: 12px !important;
            overflow: hidden;
            direction: rtl;
        }
        .kp-rich-editor .tox .tox-toolbar,
        .kp-rich-editor .tox .tox-toolbar__primary,
        .kp-rich-editor .tox .tox-menubar {
            background: #f7faf8 !important;
            border-bottom: 1px solid #e5eee8 !important;
        }
        .kp-rich-editor .tox-statusbar {
            border-top: 1px solid #e5eee8 !important;
        }
        .kp-rich-editor__textarea {
            min-height: 280px;
            width: 100%;
            border: 1px solid #d7e0da;
            border-radius: 12px;
            padding: 0.85rem 1rem;
        }
        .tox-tinymce-aux,
        .tox-dialog-wrap,
        .tox-dialog {
            z-index: 100010 !important;
        }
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
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.0/tinymce.min.js" referrerpolicy="origin"></script>
<script src="https://cdn.jsdelivr.net/npm/tinymce-i18n@24.12.30/langs7/fa.js"></script>
<script src="{{ asset('admin/js/kp-rich-editor.js') }}"></script>
@include('partials.logout-script')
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
