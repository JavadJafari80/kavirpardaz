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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap&subset=arabic" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <livewire:styles />
    <style>
        .kpa-auth-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: #F5F6F3;
            font-family: 'Vazirmatn', ui-sans-serif, system-ui, sans-serif;
            color: #202923;
        }
        .kpa-auth-page__top {
            display: flex;
            justify-content: center;
            padding: 2rem 1rem 0;
        }
        .kpa-auth-page__logo {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            gap: 0.55rem;
            text-decoration: none;
            color: inherit;
        }
        .kpa-auth-page__logo img {
            height: 44px;
            width: auto;
            object-fit: contain;
        }
        .kpa-auth-page__logo-fallback {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #1D5948;
            color: #fff;
            display: grid;
            place-items: center;
            font-size: 1.15rem;
        }
        .kpa-auth-page__logo strong {
            font-size: 0.95rem;
            font-weight: 800;
            color: #123D32;
        }
        .kpa-auth-page__body {
            flex: 1;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 1.5rem 1rem 2.5rem;
        }
        .kpa-auth-box {
            width: 100%;
            max-width: 400px;
            background: #fff;
            border: 1px solid #E6EBE7;
            border-radius: 12px;
            padding: 1.75rem 1.5rem 1.35rem;
            box-shadow: 0 1px 2px rgb(18 61 50 / 0.04);
        }
        .kpa-auth-box__title {
            margin: 0 0 0.35rem;
            text-align: center;
            font-size: 1.15rem;
            font-weight: 800;
            color: #123D32;
        }
        .kpa-auth-box__sub {
            margin: 0 0 1.4rem;
            text-align: center;
            font-size: 0.82rem;
            line-height: 1.85;
            color: #758078;
        }
        .kpa-auth-box__sub strong {
            color: #123D32;
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        .kpa-auth-box .kpa-field {
            margin-bottom: 1rem;
        }
        .kpa-auth-box .kpa-label {
            display: block;
            margin-bottom: 0.4rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: #4A5550;
        }
        .kpa-auth-box .kpa-input {
            width: 100%;
            height: 3rem;
            border: 1px solid #D5DCD7;
            border-radius: 8px;
            padding: 0 0.9rem;
            font-size: 0.95rem;
            font-family: inherit;
            background: #fff;
            color: #202923;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .kpa-auth-box .kpa-input:focus {
            outline: none;
            border-color: #1D5948;
            box-shadow: 0 0 0 3px rgb(29 89 72 / 0.12);
        }
        .kpa-auth-box .kpa-input.is-invalid {
            border-color: #B84B42;
        }
        .kpa-auth-box .kpa-input--otp {
            text-align: center;
            font-size: 1.45rem;
            font-weight: 800;
            letter-spacing: 0.35em;
            font-variant-numeric: tabular-nums;
        }
        .kpa-auth-box .kpa-error {
            margin-top: 0.4rem;
            font-size: 0.75rem;
            color: #B84B42;
        }
        .kpa-auth-box .kpa-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 3rem;
            border: 0;
            border-radius: 8px;
            background: #1D5948;
            color: #fff;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s ease;
        }
        .kpa-auth-box .kpa-btn:hover { background: #123D32; }
        .kpa-auth-box .kpa-btn:disabled { opacity: .65; cursor: not-allowed; }
        .kpa-auth-box__meta {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 0.4rem;
            margin-top: 0.95rem;
            font-size: 0.78rem;
            color: #758078;
        }
        .kpa-auth-box__meta button {
            background: none;
            border: 0;
            padding: 0;
            font: inherit;
            color: #1D5948;
            font-weight: 700;
            cursor: pointer;
        }
        .kpa-auth-box__meta button:hover { color: #8A6B2E; }
        .kpa-auth-box__legal {
            margin: 1.15rem 0 0;
            text-align: center;
            font-size: 0.72rem;
            line-height: 1.9;
            color: #8A938D;
        }
        .kpa-auth-box__legal a {
            color: #1D5948;
            font-weight: 700;
            text-decoration: none;
        }
        .kpa-auth-box__switch {
            margin-top: 1.1rem;
            padding-top: 1rem;
            border-top: 1px solid #EFF2EF;
            text-align: center;
            font-size: 0.82rem;
            color: #758078;
        }
        .kpa-auth-box__switch a {
            color: #1D5948;
            font-weight: 800;
            text-decoration: none;
        }
        .kpa-auth-box__switch a:hover { color: #8A6B2E; }
        .kpa-auth-page__foot {
            text-align: center;
            padding: 0 1rem 1.5rem;
            font-size: 0.72rem;
            color: #8A938D;
        }
        .kpa-auth-alert {
            display: flex;
            gap: 0.5rem;
            align-items: flex-start;
            margin-bottom: 1rem;
            padding: 0.7rem 0.85rem;
            border-radius: 8px;
            background: #FDF2F1;
            border: 1px solid #F0D2CF;
            color: #9A3B35;
            font-size: 0.78rem;
            line-height: 1.7;
        }
        .kpa-auth-check {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            margin: 0 0 1rem;
            font-size: 0.8rem;
            color: #4A5550;
            cursor: pointer;
        }
        .kpa-auth-check input { accent-color: #1D5948; }
        @media (max-width: 420px) {
            .kpa-auth-box { padding: 1.45rem 1.1rem 1.15rem; border-radius: 10px; }
        }
    </style>
</head>
<body class="kpa-auth-page" dir="rtl">
    <div class="kpa-auth-page__top">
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

    <footer class="kpa-auth-page__foot">
        © {{ now()->year }} کویر پرداز ارگ
    </footer>

    <livewire:scripts />
</body>
</html>
