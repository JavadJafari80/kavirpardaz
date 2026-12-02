@php
    use App\Helpers\SettingsHelper;
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? SettingsHelper::get('site_title', 'کویر پرداز ارگ') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ SettingsHelper::getLogoUrl('favicon', 'img/logo/logo11.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    @vite(['resources/css/app.css', 'resources/css/public/sgkara.css', 'resources/css/auth-panel.css', 'resources/css/public/app-shell.css', 'resources/js/app.js'])
    <livewire:styles />
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="kpa-auth-page kpa-app kpa-app--auth" dir="rtl">
    <div class="md:hidden">
        <x-public.app.header :title="$title ?? 'ورود / ثبت‌نام'" />
    </div>

    <div class="kpa-auth-page__top hidden md:flex">
        <a href="{{ route('home') }}" class="kpa-auth-page__logo" aria-label="کویر پرداز ارگ">
            @php
                $logo = SettingsHelper::getLogoUrl('logo', null);
            @endphp
            @if($logo)
                <img src="{{ $logo }}" alt="کویر پرداز ارگ">
            @else
                <span class="kpa-auth-page__logo-fallback">ک</span>
                <strong>کویر پرداز ارگ</strong>
            @endif
        </a>
    </div>

    <main class="kpa-auth-page__body">
        {{ $slot }}
    </main>

    <footer class="kpa-auth-page__foot hidden md:block">
        © {{ now()->year }} کویر پرداز ارگ
    </footer>

    <x-public.app.bottom-nav />

    <livewire:scripts />
</body>
</html>
