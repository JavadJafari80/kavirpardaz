@php
    use App\Helpers\SettingsHelper;
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', SettingsHelper::get('site_title', 'کویـر پرداز ارگ'))</title>

    <link rel="icon" type="image/x-icon"
          href="{{ SettingsHelper::getLogoUrl('favicon', 'img/logo/logo11.png') }}">

    <!-- Vazirmatn Persian font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap&subset=arabic" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    <livewire:styles />
</head>
<body class="kpa-root kpa-guest antialiased" dir="rtl">

    <!-- Ambient decorative background -->
    <div class="kpa-guest-decor" aria-hidden="true">
        <span class="orb orb-green"></span>
        <span class="orb orb-gold"></span>
        <span class="grid-lines"></span>
    </div>

    <!-- Top brand bar -->
    <header class="kpa-guest-top">
        <a href="{{ route('home') }}" class="kpa-guest-brand" aria-label="کویر پرداز ارگ">
            <span class="brand-mark">
                <i class="fas fa-chart-line"></i>
            </span>
            <span class="brand-text">
                <strong>کویـر پرداز ارگ</strong>
                <small>راهکارهای مالی و حسابداری</small>
            </span>
        </a>

        @hasSection('guest_nav')
            @yield('guest_nav')
        @else
            <a href="{{ route('home') }}" class="kpa-btn kpa-btn--ghost kpa-btn--sm">
                <i class="fas fa-arrow-right"></i> بازگشت به سایت
            </a>
        @endif
    </header>

    <main class="kpa-guest-main">
        @isset($slot)
            {{ $slot }}
        @else
            @yield('content')
        @endif
    </main>

    <footer class="kpa-guest-foot">
        <p>© {{ now()->year }} شرکت کویر پرداز ارگ — تمامی حقوق محفوظ است.</p>
    </footer>

    @stack('scripts')
    <livewire:scripts />
</body>
</html>

<style>
    /* Scoped to kpa-guest — only used by auth & error pages, never by the admin panel */
    .kpa-guest {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        font-family: var(--kpa-font);
        color: var(--kpa-text);
        background: var(--kpa-bg);
        position: relative;
        overflow-x: hidden;
    }

    .kpa-guest-decor {
        position: fixed;
        inset: 0;
        z-index: 0;
        pointer-events: none;
        overflow: hidden;
    }

    .kpa-guest-decor .orb {
        position: absolute;
        border-radius: 50%;
        filter: blur(60px);
        opacity: 0.55;
    }

    .kpa-guest-decor .orb-green {
        top: -140px;
        inset-inline-start: -120px;
        width: 380px;
        height: 380px;
        background: rgb(29 89 72 / 0.13);
    }

    .kpa-guest-decor .orb-gold {
        bottom: -160px;
        inset-inline-end: -130px;
        width: 400px;
        height: 400px;
        background: rgb(200 162 74 / 0.12);
    }

    .kpa-guest-decor .grid-lines {
        position: absolute;
        inset: 0;
        background-image: url("data:image/svg+xml,%3csvg width='100%25' height='100%25' xmlns='http://www.w3.org/2000/svg'%3e%3cpattern id='guestgrid' width='44' height='44' patternUnits='userSpaceOnUse'%3e%3crect width='22' height='22' fill='%231D5948' opacity='0.02'/%3e%3c/svg%3e");
    }

    .kpa-guest-top {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.1rem clamp(1rem, 4vw, 2rem);
    }

    .kpa-guest-brand {
        display: inline-flex;
        align-items: center;
        gap: 0.65rem;
        text-decoration: none;
    }

    .kpa-guest-brand .brand-mark {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 2.6rem;
        height: 2.6rem;
        border-radius: 0.85rem;
        background: var(--kpa-green);
        color: #FFFFFF;
        font-size: 1.05rem;
        box-shadow: 0 4px 12px -4px rgb(29 89 72 / 0.45);
    }

    .kpa-guest-brand .brand-text {
        display: flex;
        flex-direction: column;
        line-height: 1.45;
    }

    .kpa-guest-brand .brand-text strong {
        font-size: 1rem;
        font-weight: 800;
        color: var(--kpa-text);
    }

    .kpa-guest-brand .brand-text small {
        font-size: 0.64rem;
        font-weight: 600;
        color: var(--kpa-gold-deep);
        letter-spacing: 0.03em;
    }

    .kpa-guest-main {
        position: relative;
        z-index: 1;
        flex: 1 1 auto;
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: clamp(1.5rem, 4vh, 3rem) 1rem 3rem;
    }

    .kpa-guest-foot {
        position: relative;
        z-index: 1;
        text-align: center;
        padding: 1.25rem 1rem;
        font-size: 0.74rem;
        color: var(--kpa-muted);
        border-top: 1px solid var(--kpa-border);
        background: rgb(255 255 255 / 0.6);
    }

    /* Auth card shell — reused by login/register/password/error views */
    .kpa-auth-shell {
        width: 100%;
        max-width: 27rem;
        animation: kpa-fade-in 0.3s var(--kpa-ease);
    }

    .kpa-auth-shell--minimal {
        max-width: 24rem;
    }

    .kpa-auth-card {
        background: var(--kpa-surface);
        border: 1px solid var(--kpa-border);
        border-radius: var(--kpa-radius-xl);
        box-shadow: var(--kpa-shadow-md);
        padding: 2.25rem 2rem;
    }

    .kpa-auth-card--minimal {
        border: 0;
        box-shadow: 0 18px 50px -28px rgb(18 61 50 / 0.28);
        padding: 2.4rem 1.85rem 1.85rem;
        background:
            linear-gradient(180deg, rgb(255 255 255 / 0.92), #fff 40%),
            #fff;
    }

    @media (max-width: 400px) {
        .kpa-auth-card { padding: 1.75rem 1.25rem; }
        .kpa-auth-card--minimal { padding: 2rem 1.2rem 1.4rem; }
    }

    .kpa-auth-head {
        text-align: center;
        margin-bottom: 1.75rem;
    }

    .kpa-auth-head--minimal {
        margin-bottom: 1.5rem;
    }

    .kpa-auth-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 3.4rem;
        height: 3.4rem;
        border-radius: 1rem;
        background: var(--kpa-green-soft);
        border: 1px solid #C4D9CE;
        color: var(--kpa-green);
        font-size: 1.3rem;
        margin-bottom: 1rem;
    }

    .kpa-auth-mark {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 3rem;
        height: 3rem;
        margin-bottom: 1rem;
        border-radius: 999px;
        background: #123D32;
        color: #F6E7B8;
        font-size: 1.05rem;
    }

    .kpa-auth-head h1 {
        font-size: 1.2rem;
        font-weight: 800;
        color: var(--kpa-text);
        margin: 0 0 0.4rem 0;
    }

    .kpa-auth-head--minimal h1 {
        font-size: 1.45rem;
        letter-spacing: -0.02em;
        color: #123D32;
    }

    .kpa-auth-head p {
        font-size: 0.83rem;
        color: var(--kpa-muted);
        line-height: 1.8;
        margin: 0;
    }

    .kpa-auth-head--minimal p {
        font-size: 0.84rem;
        max-width: 18rem;
        margin-inline: auto;
    }

    .kpa-auth-phone {
        color: #123D32;
        font-weight: 800;
        letter-spacing: 0.02em;
    }

    .kpa-input--otp {
        text-align: center;
        font-size: 1.55rem;
        font-weight: 800;
        letter-spacing: 0.42em;
        padding-inline: 0.75rem !important;
        height: 3.4rem;
        font-variant-numeric: tabular-nums;
    }

    .kpa-auth-otp-meta {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 0.35rem;
        margin-top: 1rem;
        font-size: 0.8rem;
    }

    .kpa-auth-otp-meta .dot,
    .kpa-auth-otp-meta .muted {
        color: var(--kpa-faint);
    }

    .kpa-auth-otp-meta .kpa-link,
    .kpa-auth-otp-meta button.kpa-link {
        background: none;
        border: 0;
        padding: 0;
        cursor: pointer;
        color: var(--kpa-green);
        font-weight: 700;
        font-size: inherit;
        font-family: inherit;
    }

    .kpa-auth-otp-meta .kpa-link:hover {
        color: var(--kpa-gold-deep);
    }

    .kpa-auth-form .kpa-field:last-of-type {
        margin-bottom: 1.15rem;
    }

    .kpa-auth-foot {
        text-align: center;
        font-size: 0.82rem;
        color: var(--kpa-muted);
        margin-top: 1.4rem;
        padding-top: 1.1rem;
        border-top: 1px dashed var(--kpa-border);
    }

    .kpa-auth-foot a {
        color: var(--kpa-green);
        font-weight: 700;
        text-decoration: none;
    }

    .kpa-auth-foot a:hover { color: var(--kpa-gold-deep); }

    /* Social buttons */
    .kpa-social-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.7rem;
        margin-bottom: 1.25rem;
    }

    .kpa-social-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 0.6rem 0.75rem;
        border: 1px solid var(--kpa-border-strong);
        border-radius: var(--kpa-radius);
        background: var(--kpa-surface);
        color: var(--kpa-text);
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        transition: border-color 0.16s ease, background 0.16s ease, transform 0.16s ease;
    }

    .kpa-social-btn:hover {
        border-color: var(--kpa-green);
        background: var(--kpa-green-fog);
        transform: translateY(-1px);
    }

    /* Divider */
    .kpa-or-divider {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        color: var(--kpa-faint);
        font-size: 0.72rem;
        font-weight: 600;
        margin: 1.25rem 0;
    }

    .kpa-or-divider::before,
    .kpa-or-divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: var(--kpa-border);
    }

    /* Error page shell (replaces old bootstrap error-card) */
    .kpa-error-wrap {
        width: 100%;
        max-width: 30rem;
        text-align: center;
    }

    .kpa-error-card {
        background: var(--kpa-surface);
        border: 1px solid var(--kpa-border);
        border-radius: var(--kpa-radius-xl);
        box-shadow: var(--kpa-shadow-md);
        padding: 2.75rem 2rem;
    }

    .kpa-error-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 4.2rem;
        height: 4.2rem;
        border-radius: 50%;
        background: var(--kpa-gold-soft);
        border: 1px solid #EAD9A6;
        color: var(--kpa-gold);
        font-size: 1.7rem;
        margin-bottom: 1.2rem;
    }

    .kpa-error-code {
        font-size: 3.4rem;
        font-weight: 800;
        line-height: 1;
        color: var(--kpa-green);
        font-variant-numeric: tabular-nums;
        margin-bottom: 0.9rem;
    }

    .kpa-error-card h2 {
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--kpa-text);
        margin: 0 0 0.5rem 0;
    }

    .kpa-error-card p {
        font-size: 0.87rem;
        color: var(--kpa-muted);
        line-height: 1.85;
        margin: 0 0 1.6rem 0;
    }

    .kpa-error-actions {
        display: flex;
        gap: 0.6rem;
        justify-content: center;
        flex-wrap: wrap;
    }
</style>
