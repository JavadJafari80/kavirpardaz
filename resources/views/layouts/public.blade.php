@php
    use App\Helpers\FormatHelper;
    use App\Helpers\SettingsHelper;

    $navItems = [
        ['route' => 'home', 'label' => 'صفحه اصلی', 'active' => 'home'],
        ['route' => 'shop.index', 'label' => 'سخت‌افزار', 'active' => 'shop.*'],
        ['route' => 'services', 'label' => 'خدمات', 'active' => 'services'],
        ['route' => 'about', 'label' => 'درباره ما', 'active' => 'about'],
        ['route' => 'contact', 'label' => 'تماس با ما', 'active' => 'contact'],
    ];

    $isNavActive = fn (string $pattern) => request()->routeIs($pattern);

    $toPhoneDigits = static function (?string $value): string {
        $map = ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'];
        $normalized = strtr((string) $value, $map);

        return preg_replace('/\D+/', '', $normalized) ?: '';
    };

    $formatSupportPhone = static function (?string $raw) use ($toPhoneDigits): string {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }
        $digits = $toPhoneDigits($raw);
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return FormatHelper::faNum(substr($digits, 0, 3).' '.substr($digits, 3, 4).' '.substr($digits, 7));
        }

        return FormatHelper::faNum($raw);
    };

    $supportPhone1 = trim((string) SettingsHelper::get('contact_phone', ''));
    $supportPhone2 = trim((string) SettingsHelper::get('contact_phone_2', ''));
    $supportPhones = collect([
        ['raw' => $supportPhone1, 'digits' => $toPhoneDigits($supportPhone1), 'label' => $formatSupportPhone($supportPhone1)],
        ['raw' => $supportPhone2, 'digits' => $toPhoneDigits($supportPhone2), 'label' => $formatSupportPhone($supportPhone2)],
    ])->filter(fn ($p) => $p['raw'] !== '')->values();
@endphp

<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ $metaDescription ?? SettingsHelper::get('site_description', 'شرکت کویر پرداز ارگ – ارائه انواع نرم‌افزارهای حسابداری، پیاده‌سازی، آموزش و پشتیبانی فنی') }}">
    <meta name="keywords" content="نرم‌افزار حسابداری, سیپیدار, دشت, کویر پرداز ارگ, فروش نرم‌افزار حسابداری, پیاده‌سازی حسابداری">
    <meta name="author" content="شرکت کویر پرداز ارگ">

    <link rel="canonical" href="{{ $canonicalUrl ?? url()->current() }}">

    @if($ogImage ?? null)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif
    <meta property="og:title" content="{{ $metaTitle ?? SettingsHelper::get('site_title', 'کویـر پرداز ارگ') }}">
    <meta property="og:description" content="{{ $metaDescription ?? SettingsHelper::get('site_description', 'شرکت کویر پرداز ارگ – ارائه انواع نرم‌افزارهای حسابداری، پیاده‌سازی، آموزش و پشتیبانی فنی') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:site_name" content="{{ SettingsHelper::get('site_title', 'کویـر پرداز ارگ') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:creator" content="@kavirpardazarg">

    <link rel="icon" type="image/x-icon"
          href="{{ SettingsHelper::getLogoUrl('favicon', 'img/logo/logo11.png') }}">
    <link rel="apple-touch-icon" href="{{ SettingsHelper::getLogoUrl('favicon', 'img/logo/logo11.png') }}">

    <!-- Vazirmatn Persian font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap&subset=arabic" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')

    <title>{{ $metaTitle ?? SettingsHelper::get('site_title', 'کویـر پرداز ارگ') }} @yield('title_suffix')</title>
</head>
<body class="kpa-root antialiased {{ $bodyClass ?? '' }}" dir="rtl">

    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:start-4 focus:z-[60] focus:bg-[#123D32] focus:text-white focus:px-4 focus:py-2 focus:rounded-lg">
        برو به محتوای اصلی
    </a>

    <!-- ===== Header ===== -->
    <header id="kpaHeader" class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b" style="border-color: var(--kpa-border);">
        <div class="kpa-container">
            <div class="kpa-header-row">
                <!-- Logo -->
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 no-underline group" aria-label="کویر پرداز ارگ">
                    <span class="w-10 h-10 rounded-xl flex items-center justify-center transition-colors group-hover:bg-[#123D32]" style="background: var(--kpa-green);">
                        <i class="fas fa-chart-line text-white text-lg"></i>
                    </span>
                    <span class="leading-tight">
                        <span class="block text-lg font-extrabold tracking-tight" style="color: var(--kpa-text);">کویـر پرداز ارگ</span>
                        <span class="block text-[0.66rem] font-semibold" style="color: var(--kpa-gold-deep); letter-spacing: 0.04em;">راهکارهای مالی و حسابداری</span>
                    </span>
                </a>

                <!-- Desktop navigation -->
                <nav class="hidden lg:flex items-center gap-1" aria-label="ناوبری اصلی">
                    @foreach($navItems as $item)
                        @if($loop->first)
                            <a href="{{ route($item['route']) }}"
                               class="kpa-nav-link {{ $isNavActive($item['active']) ? 'is-active' : '' }}"
                               @if($isNavActive($item['active'])) aria-current="page" @endif>
                                {{ $item['label'] }}
                            </a>
                            <x-public.mega-menu variant="mega" />
                        @else
                            <a href="{{ route($item['route']) }}"
                               class="kpa-nav-link {{ $isNavActive($item['active']) ? 'is-active' : '' }}"
                               @if($isNavActive($item['active'])) aria-current="page" @endif>
                                {{ $item['label'] }}
                            </a>
                        @endif
                    @endforeach
                </nav>

                <!-- Actions -->
                <div class="kpa-header-actions">
                    @if($supportPhones->isNotEmpty())
                        <div class="kpa-header-support" aria-label="شماره‌های پشتیبانی">
                            <span class="kpa-header-support__icon" aria-hidden="true">
                                <i class="fas fa-headset"></i>
                            </span>
                            <div class="kpa-header-support__body">
                                <span class="kpa-header-support__label">پشتیبانی</span>
                                <div class="kpa-header-support__phones">
                                    @foreach($supportPhones as $phone)
                                        <a href="tel:{{ $phone['digits'] ?: $phone['raw'] }}" class="kpa-header-support__tel" dir="ltr">
                                            {{ $phone['label'] }}
                                        </a>
                                        @if(! $loop->last)
                                            <span class="kpa-header-support__sep" aria-hidden="true"></span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="hidden md:flex items-center gap-2">
                        <livewire:public.shop.header-cart-icon wire:key="header-cart-desktop" />
                        <x-public.account-menu variant="desktop" />
                    </div>
                    <div class="flex items-center gap-2 md:hidden">
                        <livewire:public.shop.header-cart-icon wire:key="header-cart-mobile" />
                        <button type="button" class="kpa-icon-btn" id="kpaMobileToggle" aria-label="باز کردن منو" aria-expanded="false" aria-controls="kpaMobileMenu">
                            <i class="fas fa-bars" id="kpaMobileIcon"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile menu -->
        <div class="lg:hidden hidden border-t bg-white" id="kpaMobileMenu" style="border-color: var(--kpa-border);">
            <nav class="kpa-container py-4 flex flex-col gap-1" aria-label="ناوبری موبایل">
                @foreach($navItems as $item)
                    @if($loop->first)
                        <a href="{{ route($item['route']) }}"
                           class="kpa-mobile-link {{ $isNavActive($item['active']) ? 'is-active' : '' }}">
                            <span>{{ $item['label'] }}</span>
                            <i class="fas fa-chevron-left text-[0.6rem] opacity-50"></i>
                        </a>
                        <x-public.mega-menu variant="mobile" />
                    @else
                        <a href="{{ route($item['route']) }}"
                           class="kpa-mobile-link {{ $isNavActive($item['active']) ? 'is-active' : '' }}">
                            <span>{{ $item['label'] }}</span>
                            <i class="fas fa-chevron-left text-[0.6rem] opacity-50"></i>
                        </a>
                    @endif
                @endforeach
            </nav>
            <div class="kpa-container pb-4 flex flex-col gap-2">
                @if($supportPhones->isNotEmpty())
                    <div class="kpa-header-support kpa-header-support--mobile">
                        <span class="kpa-header-support__icon" aria-hidden="true">
                            <i class="fas fa-headset"></i>
                        </span>
                        <div class="kpa-header-support__body">
                            <span class="kpa-header-support__label">پشتیبانی و مشاوره</span>
                            <div class="kpa-header-support__phones">
                                @foreach($supportPhones as $phone)
                                    <a href="tel:{{ $phone['digits'] ?: $phone['raw'] }}" class="kpa-header-support__tel" dir="ltr">
                                        {{ $phone['label'] }}
                                    </a>
                                    @if(! $loop->last)
                                        <span class="kpa-header-support__sep" aria-hidden="true"></span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
                <x-public.account-menu variant="mobile" />
                <livewire:public.shop.header-cart-icon variant="menu" wire:key="header-cart-menu" />
            </div>
        </div>
    </header>

    <!-- ===== Flash messages ===== -->
    <div class="kpa-flash" aria-live="polite">
        @if(session('success'))
            <div class="kpa-flash-item kpa-flash-item--success">
                <i class="fas fa-circle-check"></i><span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="kpa-flash-item kpa-flash-item--error">
                <i class="fas fa-circle-exclamation"></i><span>{{ session('error') }}</span>
            </div>
        @endif
        @if(session('warning'))
            <div class="kpa-flash-item kpa-flash-item--warning">
                <i class="fas fa-triangle-exclamation"></i><span>{{ session('warning') }}</span>
            </div>
        @endif
        @if(session('info'))
            <div class="kpa-flash-item kpa-flash-item--info">
                <i class="fas fa-circle-info"></i><span>{{ session('info') }}</span>
            </div>
        @endif
    </div>

    <main id="main-content" class="min-h-[60vh]">
        @if (isset($slot) && trim($slot->toHtml()) !== '')
            {{ $slot }}
        @else
            @yield('content')
        @endif
    </main>

    <!-- ===== Footer ===== -->
    <footer class="border-t" style="border-color: var(--kpa-border); background: linear-gradient(180deg, #123D32 0%, #143F35 100%);">
        <div class="kpa-container py-14 text-white">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
                <div class="lg:col-span-2 max-w-sm">
                    <div class="flex items-center gap-2.5 mb-5">
                        <span class="w-10 h-10 rounded-xl flex items-center justify-center" style="background: rgb(200 162 74 / 0.15); border: 1px solid rgb(200 162 74 / 0.35);">
                            <i class="fas fa-chart-line" style="color: var(--kpa-gold-light);"></i>
                        </span>
                        <span class="text-lg font-extrabold tracking-tight text-white">کویـر پرداز ارگ</span>
                    </div>
                    <p class="text-sm leading-8 mb-6" style="color: rgb(255 255 255 / 0.65);">
                        شرکت کویر پرداز ارگ ارائه‌دهنده نرم‌افزارهای حسابداری سیپیدار و دشت، خدمات پیاده‌سازی، آموزش و پشتیبانی فنی است؛ همراه سازمان شما از راه‌اندازی تا توسعه.
                    </p>
                    <div class="flex gap-3">
                        <a href="#" aria-label="اینستاگرام" class="kpa-footer-social"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="لینکدین" class="kpa-footer-social"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" aria-label="تلگرام" class="kpa-footer-social"><i class="fab fa-telegram-plane"></i></a>
                    </div>
                </div>

                <div>
                    <h4 class="text-sm font-extrabold mb-5" style="color: var(--kpa-gold-light);">نرم‌افزار</h4>
                    <ul class="space-y-3 text-sm kpa-footer-list">
                        {{-- Fed by the same catalog data as the mega menu --}}
                        <x-public.mega-menu variant="footer" />
                        <li><a href="{{ route('pricing') }}">پیکربندی قیمت</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-sm font-extrabold mb-5" style="color: var(--kpa-gold-light);">دسترسی سریع</h4>
                    <ul class="space-y-3 text-sm kpa-footer-list">
                        <li><a href="{{ route('shop.index') }}">سخت‌افزار</a></li>
                        <li><a href="{{ route('about') }}">درباره ما</a></li>
                        <li><a href="{{ route('services') }}">خدمات و پشتیبانی</a></li>
                        <li><a href="{{ route('contact') }}">تماس با ما</a></li>
                        @auth
                            <li><a href="{{ route('login') }}">حساب کاربری</a></li>
                        @else
                            <li><a href="{{ route('register') }}">ثبت‌نام</a></li>
                        @endauth
                    </ul>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-10 pt-8 border-t" style="border-color: rgb(255 255 255 / 0.1);">
                <div class="flex items-center gap-3 text-sm" style="color: rgb(255 255 255 / 0.7);">
                    <i class="fas fa-map-marker-alt" style="color: var(--kpa-gold-light);"></i>
                    <span>{{ SettingsHelper::get('address', 'تهران، خیابان ولیعصر، پلاک ۱۲۳') }}</span>
                </div>
                <div class="flex items-center gap-3 text-sm" style="color: rgb(255 255 255 / 0.7);">
                    <i class="fas fa-phone" style="color: var(--kpa-gold-light);"></i>
                    <a href="tel:{{ SettingsHelper::get('contact_phone') }}" class="hover:text-white transition-colors">{{ SettingsHelper::get('contact_phone', '۰۲۱-۸۸۸۸۱۲۳۴') }}</a>
                </div>
                <div class="flex items-center gap-3 text-sm" style="color: rgb(255 255 255 / 0.7);">
                    <i class="fas fa-envelope" style="color: var(--kpa-gold-light);"></i>
                    <a href="mailto:{{ SettingsHelper::get('contact_email') }}" class="hover:text-white transition-colors">{{ SettingsHelper::get('contact_email', 'info@kavirpardazarg.ir') }}</a>
                </div>
            </div>

            <div class="border-t mt-8 pt-7 flex flex-col md:flex-row justify-between items-center gap-3" style="border-color: rgb(255 255 255 / 0.1);">
                <p class="text-xs" style="color: rgb(255 255 255 / 0.5);">
                    © {{ now()->year }} شرکت کویر پرداز ارگ. تمامی حقوق محفوظ است.
                </p>
                <div class="flex gap-6 text-xs" style="color: rgb(255 255 255 / 0.5);">
                    <a href="#" class="hover:text-white transition-colors">حریم خصوصی</a>
                    <a href="#" class="hover:text-white transition-colors">شرایط استفاده</a>
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')

    <script>
        (function () {
            var toggle = document.getElementById('kpaMobileToggle');
            var menu = document.getElementById('kpaMobileMenu');
            var icon = document.getElementById('kpaMobileIcon');
            if (!toggle || !menu) return;

            toggle.addEventListener('click', function () {
                var hidden = menu.classList.toggle('hidden');
                toggle.setAttribute('aria-expanded', hidden ? 'false' : 'true');
                if (icon) {
                    icon.classList.toggle('fa-bars', hidden);
                    icon.classList.toggle('fa-xmark', !hidden);
                }
            });

            menu.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    menu.classList.add('hidden');
                    toggle.setAttribute('aria-expanded', 'false');
                    if (icon) {
                        icon.classList.add('fa-bars');
                        icon.classList.remove('fa-xmark');
                    }
                });
            });

            // Desktop mega menu: click toggle (hover/focus handled in CSS)
            var megaTrigger = document.getElementById('kpaMegaTrigger');
            var mega = document.getElementById('kpaMega');

            if (megaTrigger && mega) {
                var closeMega = function () {
                    mega.classList.remove('is-open');
                    megaTrigger.setAttribute('aria-expanded', 'false');
                };

                megaTrigger.addEventListener('click', function () {
                    var open = mega.classList.toggle('is-open');
                    megaTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
                });

                document.addEventListener('click', function (event) {
                    if (!mega.contains(event.target)) closeMega();
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') closeMega();
                });
            }

            // Mobile products accordion
            var mobileTrigger = document.getElementById('kpaMegaMobileTrigger');
            var mobilePanel = document.getElementById('kpaMegaMobilePanel');

            if (mobileTrigger && mobilePanel) {
                mobileTrigger.addEventListener('click', function () {
                    var open = mobilePanel.classList.toggle('is-open');
                    mobileTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            }
        })();
    </script>
</body>
</html>

<style>
    /* Scoped styles for the public layout only (kpa- prefix) */
    .kpa-nav-link {
        display: inline-flex;
        align-items: center;
        padding: 0.45rem 0.8rem;
        color: var(--kpa-text);
        font-weight: 600;
        font-size: 0.85rem;
        text-decoration: none;
        border-radius: 0.55rem;
        transition: color 0.16s ease, background 0.16s ease;
    }

    .kpa-nav-link:hover {
        color: var(--kpa-green);
        background: var(--kpa-green-fog);
    }

    .kpa-nav-link.is-active {
        color: var(--kpa-green);
        background: var(--kpa-green-soft);
    }

    .kpa-mobile-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.7rem 0.85rem;
        border-radius: 0.65rem;
        font-size: 0.88rem;
        font-weight: 600;
        color: var(--kpa-text);
        text-decoration: none;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .kpa-mobile-link:hover { background: var(--kpa-bg); }

    .kpa-mobile-link.is-active {
        background: var(--kpa-green-soft);
        color: var(--kpa-green-dark);
    }

    /* ===== Products mega menu (header) ===== */
    .kpa-mega {
        position: static;
        display: inline-flex;
    }

    .kpa-mega .kpa-mega-caret {
        margin-inline-start: 0.35rem;
        transition: transform 0.18s ease;
    }

    .kpa-mega.is-open .kpa-mega-caret,
    .kpa-mega:hover .kpa-mega-caret {
        transform: rotate(180deg);
    }

    .kpa-mega .kpa-mega-trigger {
        width: 100%;
        font-family: inherit;
        border: 0;
        background: none;
        cursor: pointer;
    }

    .kpa-mega.is-open .kpa-nav-link,
    .kpa-mega:hover .kpa-nav-link {
        color: var(--kpa-green);
        background: var(--kpa-green-soft);
    }

    .kpa-mega-panel {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: #fff;
        border-bottom: 1px solid var(--kpa-border);
        box-shadow: 0 18px 40px rgba(18, 61, 50, .12);
        opacity: 0;
        visibility: hidden;
        transform: translateY(8px);
        transition: opacity .18s ease, transform .18s ease, visibility .18s;
        pointer-events: none;
        z-index: 55;
    }

    .kpa-mega:hover .kpa-mega-panel,
    .kpa-mega:focus-within .kpa-mega-panel,
    .kpa-mega.is-open .kpa-mega-panel {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
        pointer-events: auto;
    }

    .kpa-mega-inner {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 1.5rem;
        padding-top: 1.4rem;
        padding-bottom: 1.6rem;
    }

    .kpa-mega-group.is-wide {
        grid-column: span 2;
    }

    .kpa-mega-group-head {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding-bottom: 0.65rem;
        margin-bottom: 0.65rem;
        border-bottom: 1px solid var(--kpa-border);
    }

    .kpa-mega-group-icon {
        width: 1.9rem;
        height: 1.9rem;
        border-radius: 0.6rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: var(--kpa-green-soft);
        color: var(--kpa-green-dark);
        font-size: 0.8rem;
    }

    .kpa-mega-group-title {
        font-weight: 800;
        font-size: 0.92rem;
        color: var(--kpa-green-dark);
    }

    .kpa-mega-group-count {
        font-size: 0.68rem;
        font-weight: 700;
        color: var(--kpa-muted);
        background: var(--kpa-bg);
        border-radius: 999px;
        padding: 0.12rem 0.55rem;
    }

    .kpa-mega-items {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
    }

    .kpa-mega-items.is-two-col {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.15rem 1rem;
    }

    .kpa-mega-item {
        display: flex;
        align-items: flex-start;
        gap: 0.55rem;
        padding: 0.45rem 0.5rem;
        border-radius: 0.6rem;
        text-decoration: none;
        transition: background .15s ease;
    }

    .kpa-mega-item:hover {
        background: var(--kpa-green-fog);
    }

    .kpa-mega-item-dot {
        width: 0.42rem;
        height: 0.42rem;
        border-radius: 50%;
        background: var(--kpa-gold);
        margin-top: 0.45rem;
        flex-shrink: 0;
    }

    .kpa-mega-item-label {
        display: block;
        font-size: 0.84rem;
        font-weight: 700;
        color: var(--kpa-text);
        transition: color .15s ease;
    }

    .kpa-mega-item:hover .kpa-mega-item-label {
        color: var(--kpa-green-dark);
    }

    .kpa-mega-item-desc {
        display: block;
        font-size: 0.72rem;
        color: var(--kpa-muted);
        margin-top: 0.1rem;
    }

    .kpa-mega-empty {
        color: var(--kpa-muted);
        font-size: 0.85rem;
        padding: 0.5rem 0;
    }

    /* ===== Mobile products accordion ===== */
    .kpa-mega-mobile-trigger {
        width: 100%;
        font-family: inherit;
        border: 0;
        background: none;
        cursor: pointer;
    }

    .kpa-mega-mobile-trigger .kpa-mega-mobile-caret {
        transition: transform 0.2s ease;
    }

    .kpa-mega-mobile-trigger.is-open .kpa-mega-mobile-caret {
        transform: rotate(180deg);
    }

    .kpa-mega-mobile-panel {
        overflow: hidden;
        max-height: 0;
        transition: max-height 0.25s ease;
    }

    .kpa-mega-mobile-panel.is-open {
        max-height: 60rem;
    }

    .kpa-mega-mobile-body {
        padding: 0.25rem 0.6rem 0.6rem;
        display: flex;
        flex-direction: column;
        gap: 0.9rem;
    }

    .kpa-mega-mobile-group-title {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.78rem;
        font-weight: 800;
        color: var(--kpa-green-dark);
        margin-bottom: 0.4rem;
    }

    .kpa-mega-mobile-group-title i {
        color: var(--kpa-gold);
    }

    .kpa-mega-mobile-items {
        display: flex;
        flex-direction: column;
        gap: 0.2rem;
    }

    .kpa-mega-mobile-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.55rem 0.75rem;
        border-radius: 0.6rem;
        background: var(--kpa-surface-alt, #FBFCFA);
        font-size: 0.83rem;
        font-weight: 600;
        color: var(--kpa-text);
        text-decoration: none;
    }

    .kpa-mega-mobile-item:active {
        background: var(--kpa-green-soft);
    }

    .kpa-footer-social {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.4rem;
        height: 2.4rem;
        border-radius: 0.75rem;
        border: 1px solid rgb(255 255 255 / 0.16);
        color: rgb(255 255 255 / 0.75);
        font-size: 0.95rem;
        text-decoration: none;
        transition: all 0.18s ease;
    }

    .kpa-footer-social:hover {
        background: rgb(200 162 74 / 0.18);
        border-color: rgb(200 162 74 / 0.45);
        color: var(--kpa-gold-light);
    }

    .kpa-footer-list a {
        color: rgb(255 255 255 / 0.65);
        text-decoration: none;
        transition: color 0.15s ease;
    }

    .kpa-footer-list a:hover { color: var(--kpa-gold-light); }

    .kpa-root .sr-only:not(:focus):not(:focus-within) {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border-width: 0;
    }
</style>
