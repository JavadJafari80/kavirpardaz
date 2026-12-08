@php
    $logoUrl = asset('img/logo/logo11.png');
    $siteTitle = 'کویر پرداز ارگ';
    $supportPhone = '056-33331999';

    try {
        if (class_exists(\Packages\Settings\Helpers\SettingsHelper::class)) {
            $logoUrl = \Packages\Settings\Helpers\SettingsHelper::getLogoUrl('main', 'img/logo/logo11.png') ?: $logoUrl;
            $siteTitle = \Packages\Settings\Helpers\SettingsHelper::get('site_title', $siteTitle) ?: $siteTitle;
            $supportPhone = \Packages\Settings\Helpers\SettingsHelper::get(
                'phone_display',
                \Packages\Settings\Helpers\SettingsHelper::get('phone', $supportPhone)
            ) ?: $supportPhone;
        }
    } catch (\Throwable $e) {
        // صفحات خطا نباید به خاطر تنظیمات/دیتابیس از کار بیفتند
    }

    $code = $code ?? '404';
    $badge = $badge ?? 'خطا';
    $title = $title ?? 'خطایی رخ داده است';
    $description = $description ?? 'لطفاً دوباره تلاش کنید یا به صفحه اصلی بازگردید.';
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#004737">
    <title>{{ $title }} | {{ $siteTitle }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('img/logo/logo11.png') }}">
    <link rel="stylesheet" href="{{ asset('css/all.min.css') }}">
    @vite(['resources/css/public/sgkara.css', 'resources/css/public/error-pages.css'])
</head>
<body class="kpa-err kpa-err--{{ $code }}">
    <div class="kpa-err__shapes" aria-hidden="true">
        <span class="kpa-err__shape kpa-err__shape--a"></span>
        <span class="kpa-err__shape kpa-err__shape--b"></span>
        <span class="kpa-err__shape kpa-err__shape--c"></span>
    </div>

    <div class="kpa-err__shell">
        <a href="{{ url('/') }}" class="kpa-err__brand" aria-label="{{ $siteTitle }}">
            <img src="{{ $logoUrl }}" alt="" width="44" height="44">
            <span>{{ $siteTitle }}</span>
        </a>

        <main class="kpa-err__main">
            <div class="kpa-err__visual" aria-hidden="true">
                <span class="kpa-err__glow"></span>
                <span class="kpa-err__code">{{ $code }}</span>
                @yield('illustration')
            </div>

            <div class="kpa-err__content">
                <div class="kpa-err__badge">
                    <i class="fas fa-circle-info" aria-hidden="true"></i>
                    <span>{{ $badge }}</span>
                </div>
                <h1 class="kpa-err__title">{{ $title }}</h1>
                <p class="kpa-err__desc">{{ $description }}</p>
                <div class="kpa-err__actions">
                    @yield('actions')
                </div>
            </div>
        </main>

        <footer class="kpa-err__meta">
            <span>نماینده فروش راهکاران ابری، سپیدار و دشت</span>
            <span>
                پشتیبانی:
                <a href="tel:{{ preg_replace('/\D+/', '', $supportPhone) }}" dir="ltr">{{ $supportPhone }}</a>
            </span>
        </footer>
    </div>
</body>
</html>
