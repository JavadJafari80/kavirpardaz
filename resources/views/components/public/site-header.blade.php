@php
    use Packages\Settings\Helpers\SettingsHelper;

    $logoUrl = SettingsHelper::getLogoUrl('main', 'img/logo/logo11.png');
    $siteTitle = SettingsHelper::get('site_title', 'کویر پرداز ارگ');
    $phone = SettingsHelper::get('phone', '۰۹۱۵۵۶۱۲۷۴۲');
    $phoneDisplay = SettingsHelper::get('phone_display', '۰۹۱۵۵۶۱۲۷۴۲');
    $workingHours = SettingsHelper::get('working_hours', 'شنبه تا چهارشنبه ۸ الی ۱۷');
    $navActive = fn (string $pattern) => request()->routeIs($pattern);
@endphp

<header id="kpaHeader" class="sticky top-0 z-40 shadow-soft" data-home="0">
    {{-- Desktop S-Curve header (1024px+) — tablet keeps app chrome to avoid clipped nav --}}
    <div class="hidden lg:block relative bg-[#042530] kpa-sh-desktop">
        <div class="kpa-sh-desktop-inner">
            <div class="absolute inset-0 pointer-events-none overflow-hidden" aria-hidden="true">
                <svg class="w-full h-full kpa-sh-curve" viewBox="0 0 1440 164" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M 0 42 L 1015 42 C 1075 42, 1085 0, 1135 0 L 1440 0 L 1440 48 C 1385 78, 1375 122, 1280 122 L 0 122 Z" fill="#FFFFFF"/>
                </svg>
            </div>

            <div class="relative z-10 max-w-[1400px] mx-auto px-6 xl:px-10">
                <div class="kpa-sh-utility kpa-sh-utility--desktop h-[42px] flex items-center justify-between text-xs pl-[310px] xl:pl-[340px]">
                    <div class="flex items-center gap-2.5 text-brand-dark">
                        <a href="tel:{{ preg_replace('/\D+/', '', $phone) }}" class="inline-flex items-center gap-1.5 font-medium hover:text-brand-gold transition-colors" dir="ltr">
                            <span class="tracking-wide">{{ $phoneDisplay }}</span>
                            <svg class="w-3.5 h-3.5 text-brand-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2"/></svg>
                        </a>
                        <span class="h-3.5 w-px bg-brand-dark/20"></span>
                        <a href="{{ route('consultation.booking') }}" class="hover:text-brand-gold transition-colors">پشتیبانی</a>
                        <span class="h-3.5 w-px bg-brand-dark/20"></span>
                        <a href="{{ route('affiliate') }}" class="hover:text-brand-gold transition-colors {{ $navActive('affiliate*') ? 'text-brand-gold font-semibold' : '' }}">همکاری در فروش</a>
                    </div>
                    <div class="flex items-center gap-2 text-white/90">
                        <svg class="w-4 h-4 text-brand-goldLight" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
                        <span>ساعات کاری: {{ $workingHours }}</span>
                    </div>
                </div>

                <div class="kpa-sh-middle h-[80px] flex items-center justify-between gap-6">
                    <a href="{{ route('home') }}" class="kpa-sh-brand flex items-center gap-3.5 shrink-0 -mt-5 pr-0 group" aria-label="{{ $siteTitle }}">
                        <img src="{{ $logoUrl }}" alt="{{ $siteTitle }}" class="w-12 h-12 object-contain shrink-0 transition-transform duration-300 group-hover:scale-105" width="48" height="48">
                        <span class="text-2xl xl:text-[26px] font-extrabold text-[#042530] tracking-tight">{{ $siteTitle }}</span>
                    </a>

                    <div class="relative flex-1 max-w-2xl mx-auto kpa-sh-search" id="kpaSearchWrap">
                        <livewire:public.header-search wire:key="header-search-main" />
                    </div>

                    <div class="flex items-center gap-4 shrink-0">
                        <x-public.account-menu variant="nav" />
                        <span class="h-6 w-px bg-black/15" aria-hidden="true"></span>
                        <livewire:public.shop.header-cart-icon variant="nav" />
                    </div>
                </div>

                <nav class="h-[42px] flex items-center justify-start gap-7 xl:gap-9 text-[13px] font-medium text-white pl-32" aria-label="ناوبری اصلی">
                    <a href="{{ route('home') }}" class="hover:text-brand-goldLight transition-colors py-2 font-semibold {{ $navActive('home') ? 'text-brand-goldLight' : 'text-white' }}">صفحه اصلی</a>

                    <x-public.mega-menu type="software" label="فروش نرم‌افزار" variant="mega" />
                    <x-public.mega-menu type="hardware" label="فروشگاه سخت‌افزار" variant="mega" />
                    @if (\Illuminate\Support\Facades\Route::has('education.index'))
                        <a href="{{ route('education.index') }}" class="hover:text-brand-goldLight transition-colors py-2 {{ $navActive('education.*') ? 'text-brand-goldLight' : '' }}">آموزش‌های ویدیویی</a>
                    @endif

                    <div class="kpa-nav-drop" id="kpaSupportDrop" data-drop="support">
                        <button type="button"
                                class="kpa-mh__link kpa-nav-drop-trigger {{ $navActive('services') || $navActive('consultation.*') ? 'is-active' : '' }}"
                                id="kpaSupportTrigger"
                                aria-haspopup="true"
                                aria-expanded="false"
                                aria-controls="kpaSupportPanel">
                            خدمات و پشتیبانی
                            <i class="fas fa-chevron-down text-[0.6rem] kpa-mega-caret" aria-hidden="true"></i>
                        </button>
                        <div class="kpa-nav-drop-panel" id="kpaSupportPanel" role="menu" aria-label="خدمات و پشتیبانی" hidden>
                            <a href="{{ route('services') }}" class="kpa-nav-drop-item" role="menuitem">
                                <span class="kpa-nav-drop-item__icon"><i class="fas fa-screwdriver-wrench"></i></span>
                                <span>
                                    <strong>نصب، استقرار و آموزش</strong>
                                    <small>راه‌اندازی کامل سامانه حسابداری</small>
                                </span>
                            </a>
                            <a href="{{ route('consultation.booking') }}" class="kpa-nav-drop-item kpa-nav-drop-item--accent" role="menuitem">
                                <span class="kpa-nav-drop-item__icon"><i class="fas fa-calendar-check"></i></span>
                                <span>
                                    <strong>رزرو جلسه مشاوره آنلاین</strong>
                                    <small>مشاوره تخصصی با کارشناس فروش</small>
                                </span>
                            </a>
                            <a href="{{ route('contact') }}" class="kpa-nav-drop-item" role="menuitem">
                                <span class="kpa-nav-drop-item__icon"><i class="fas fa-headset"></i></span>
                                <span>
                                    <strong>پشتیبانی و تماس</strong>
                                    <small>ارتباط مستقیم با تیم پشتیبانی</small>
                                </span>
                            </a>
                        </div>
                    </div>

                    <a href="{{ route('articles.index') }}" class="hover:text-brand-goldLight transition-colors py-2 {{ $navActive('articles.*') ? 'text-brand-goldLight' : '' }}">مقالات و اخبار</a>
                    <a href="{{ route('about') }}" class="hover:text-brand-goldLight transition-colors py-2 {{ $navActive('about') ? 'text-brand-goldLight' : '' }}">درباره ما</a>
                    <a href="{{ route('contact') }}" class="hover:text-brand-goldLight transition-colors py-2 {{ $navActive('contact') ? 'text-brand-goldLight' : '' }}">تماس با ما</a>
                    <span class="kpa-sh-affiliate-hang" id="kpaAffiliateHang" data-affiliate-hang>
                        <span class="kpa-sh-affiliate-hang__swing">
                            <span class="kpa-sh-affiliate-hang__string" aria-hidden="true"></span>
                            <a href="{{ route('affiliate') }}"
                               class="kpa-sh-affiliate-btn {{ $navActive('affiliate*') || $navActive('marketer.*') ? 'is-active' : '' }}">
                                همکاری در فروش
                            </a>
                        </span>
                    </span>
                </nav>
            </div>
        </div>
    </div>

    {{-- Flyout dock sits outside overflow:hidden so mega/support panels are not clipped --}}
    <div id="kpaNavFlyouts" class="kpa-nav-flyouts" aria-hidden="true">
        <button type="button" class="kpa-nav-flyouts__scrim" id="kpaNavFlyoutScrim" tabindex="-1" aria-label="بستن منو" hidden></button>
    </div>

    {{-- Phone/tablet app header (≤1023px) — no hamburger; secondary links via browse/home --}}
    <div class="lg:hidden">
        <x-public.app.header />
    </div>
</header>
