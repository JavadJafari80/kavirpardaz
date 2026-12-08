@props([
    'title' => null,
    'variant' => null, // search | title | profile
])

@php
    use Packages\Settings\Helpers\SettingsHelper;

    $logoUrl = SettingsHelper::getLogoUrl('main', 'img/logo/logo11.png');
    $siteTitle = SettingsHelper::get('site_title', 'کویر پرداز ارگ');
    $isHome = request()->routeIs('home');
    $isCart = request()->routeIs('shop.cart');
    $isPdp = request()->routeIs('shop.product');
    $isCalc = request()->routeIs('products.price') || request()->routeIs('pricing') || request()->routeIs('pricing.*') || request()->routeIs('checkout*');
    $isAbout = request()->routeIs('about');
    $isContact = request()->routeIs('contact');
    $isAccount = request()->routeIs('account.*');
    $isAuth = request()->routeIs('login') || request()->routeIs('register');

    if ($variant === null) {
        if ($isPdp) {
            $variant = 'pdp';
        } elseif ($isCalc || $isCart || $isAuth || $isAbout || $isContact) {
            $variant = 'title';
        } elseif (request()->routeIs('account.dashboard')) {
            $variant = 'profile';
        } elseif ($isAccount) {
            $variant = 'title';
        } else {
            $variant = 'search';
        }
    }

    $accountTitles = [
        'account.dashboard' => 'پنل کاربری',
        'account.orders' => 'سفارش‌های من',
        'account.orders.show' => 'جزئیات سفارش',
        'account.store-orders' => 'سفارش‌های سخت‌افزار',
        'account.wishlist' => 'علاقه‌مندی‌ها',
        'account.consultations' => 'جلسات مشاوره',
        'account.consultations.show' => 'جزئیات مشاوره',
        'account.payments' => 'پرداخت‌ها',
        'account.wallet' => 'کیف پول',
        'account.wallet.charge' => 'شارژ کیف پول',
        'account.invoices' => 'پیش‌فاکتورها',
        'account.invoices.show' => 'جزئیات پیش‌فاکتور',
        'account.notifications' => 'اعلان‌ها',
        'account.profile' => 'اطلاعات حساب',
        'account.support' => 'پشتیبانی',
    ];

    $accountTitle = null;
    foreach ($accountTitles as $routeName => $label) {
        if (request()->routeIs($routeName)) {
            $accountTitle = $label;
            break;
        }
    }

    $pageTitle = ($title !== null && trim((string) $title) !== '' && trim((string) $title) !== 'پنل کاربری')
        ? $title
        : ($accountTitle
            ?? ($isPdp ? 'جزئیات محصول' : null)
            ?? ($isCalc ? 'محاسبه قیمت' : null)
            ?? ($isCart ? 'سبد خرید' : null)
            ?? ($isAbout ? 'درباره ما' : null)
            ?? ($isContact ? 'تماس با ما' : null)
            ?? ($isAuth ? 'ورود / ثبت‌نام' : null)
            ?? ($isAccount ? 'پنل کاربری' : null));

    $backUrl = url()->previous() !== url()->current()
        ? url()->previous()
        : ($isAccount ? route('account.dashboard') : route('home'));
@endphp

<div class="kpa-app-header kpa-app-header--{{ $variant }}" @if($variant === 'search') x-data="{ searchOpen: false }" @endif>
    @if ($variant === 'profile')
        <div class="kpa-app-header__profile-bar">
            <p class="kpa-app-header__profile-title">{{ $pageTitle ?? 'پروفایل' }}</p>
            <a href="{{ route('consultation.booking') }}" class="kpa-app-header__support">
                <i class="fas fa-headset" aria-hidden="true"></i>
                <span>پشتیبانی</span>
            </a>
        </div>
    @elseif ($variant === 'pdp' || $variant === 'title')
        <div class="kpa-app-header__title-bar">
            <a href="{{ $isAccount ? $backUrl : (url()->previous() !== url()->current() ? url()->previous() : route('shop.index')) }}"
               class="kpa-app-header__back"
               aria-label="بازگشت">
                <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </a>
            <p class="kpa-app-header__title">{{ $pageTitle ?? $siteTitle }}</p>
            @if ($variant === 'pdp')
                <div class="kpa-app-header__pdp-actions">
                    <button type="button"
                            class="kpa-app-header__icon-btn"
                            onclick="if (navigator.share) { navigator.share({ title: document.title, url: location.href }).catch(function(){}); } else { navigator.clipboard && navigator.clipboard.writeText(location.href); }"
                            aria-label="اشتراک‌گذاری">
                        <i class="fas fa-share-nodes" aria-hidden="true"></i>
                    </button>
                    <a href="{{ route('shop.cart') }}" class="kpa-app-header__icon-btn" aria-label="سبد خرید">
                        <i class="fas fa-shopping-bag" aria-hidden="true"></i>
                    </a>
                </div>
            @endif
        </div>
    @else
        <div class="kpa-app-header__search-bar">
            @unless ($isHome)
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}"
                   class="kpa-app-header__back"
                   aria-label="بازگشت">
                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            @endunless

            <button type="button"
                    class="kpa-app-header__search-pill"
                    @click="searchOpen = true"
                    aria-label="جستجو">
                <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                <span class="kpa-app-header__search-text">
                    جستجو در <em>{{ $siteTitle }}</em>
                </span>
            </button>
        </div>

        <div class="kpa-app-header__search-sheet"
             x-show="searchOpen"
             x-cloak
             x-transition.opacity
             @keydown.escape.window="searchOpen = false"
             role="dialog"
             aria-modal="true"
             aria-label="جستجو">
            <div class="kpa-app-header__search-sheet-bar">
                <button type="button" class="kpa-app-header__back" @click="searchOpen = false" aria-label="بستن">
                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </button>
                <div class="kpa-app-header__search-sheet-input" id="kpaSearchWrapMobile">
                    <livewire:public.header-search wire:key="header-search-app" />
                </div>
            </div>
        </div>
    @endif
</div>
