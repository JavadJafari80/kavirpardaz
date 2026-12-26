@php
    use Packages\Settings\Helpers\SettingsHelper;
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
    <meta name="google-site-verification" content="4AeJAxC59tNcxicTzSAmTHTHqMINwS40BvnyR-erHYo">
    @if (! empty($robots))
        <meta name="robots" content="{{ $robots }}">
    @endif

    <link rel="canonical" href="{{ $canonicalUrl ?? url()->current() }}">

    @if($ogImage ?? null)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif
    <meta property="og:title" content="{{ $metaTitle ?? SettingsHelper::get('site_title', 'کویـر پرداز ارگ') }}">
    <meta property="og:description" content="{{ $metaDescription ?? SettingsHelper::get('site_description', 'شرکت کویر پرداز ارگ – ارائه انواع نرم‌افزارهای حسابداری، پیاده‌سازی، آموزش و پشتیبانی فنی') }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:site_name" content="{{ SettingsHelper::get('site_title', 'کویـر پرداز ارگ') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:creator" content="@kavirpardazarg">

    <link rel="icon" type="image/x-icon"
          href="{{ SettingsHelper::getLogoUrl('favicon', 'img/logo/logo11.png') }}">
    <link rel="apple-touch-icon" href="{{ SettingsHelper::getLogoUrl('favicon', 'img/logo/logo11.png') }}">

    <link rel="stylesheet" href="{{ asset('css/all.min.css') }}">

    @vite(['resources/css/app.css', 'resources/css/public/sgkara.css', 'resources/css/public/brand-utils.css', 'resources/css/public/site-header.css', 'resources/css/public/page-shell.css', 'resources/css/public/app-shell.css', 'resources/css/public/skeleton.css', 'resources/js/public/skeleton.js'])
    @stack('styles')
    <livewire:styles />

    <title>{{ $metaTitle ?? SettingsHelper::get('site_title', 'کویـر پرداز ارگ') }} @yield('title_suffix')</title>
</head>
<body class="kpa-root kpa-app antialiased {{ $bodyClass ?? '' }}" dir="rtl">

    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:start-4 focus:z-[60] focus:bg-[#042530] focus:text-white focus:px-4 focus:py-2 focus:rounded-lg">
        برو به محتوای اصلی
    </a>

    <x-public.site-header />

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

    @php
        $footerPhone = trim((string) SettingsHelper::get('contact_phone', ''));
        $footerEmail = trim((string) SettingsHelper::get('contact_email', ''));
        $footerAddress = trim((string) SettingsHelper::get('address', ''));
        $footerInstagram = trim((string) SettingsHelper::get('social_instagram', ''));
        $footerLinkedin = trim((string) SettingsHelper::get('social_linkedin', ''));
        $footerTelegram = trim((string) SettingsHelper::get('social_telegram', ''));
        $footerLogo = SettingsHelper::getLogoUrl('main', 'img/logo/logo11.png');
        $footerTitle = SettingsHelper::get('site_title', 'کویر پرداز ارگ');
        $footerDesc = SettingsHelper::get('site_description', 'ارائه‌دهنده راهکارهای نرم‌افزاری، سخت‌افزاری و مشاوره تخصصی.');
    @endphp

    <!-- ===== Footer ===== -->
    <footer class="kpa-ft">
        <div class="kpa-container kpa-ft__grid">
            <div class="kpa-ft__brand">
                <a href="{{ route('home') }}" class="kpa-ft__logo-row">
                    <img src="{{ $footerLogo }}" alt="{{ $footerTitle }}" width="40" height="40">
                    <span>{{ $footerTitle }}</span>
                </a>
                <p>{{ $footerDesc }}</p>
                <div class="kpa-ft__social">
                    @if($footerInstagram !== '')
                        <a href="{{ $footerInstagram }}" target="_blank" rel="noopener" aria-label="اینستاگرام"><i class="fab fa-instagram"></i></a>
                    @endif
                    @if($footerLinkedin !== '')
                        <a href="{{ $footerLinkedin }}" target="_blank" rel="noopener" aria-label="لینکدین"><i class="fab fa-linkedin-in"></i></a>
                    @endif
                    @if($footerTelegram !== '')
                        <a href="{{ $footerTelegram }}" target="_blank" rel="noopener" aria-label="تلگرام"><i class="fab fa-telegram-plane"></i></a>
                    @endif
                </div>
            </div>

            <div>
                <h4>لینک‌های مفید</h4>
                <ul class="kpa-ft__list">
                    <li><a href="{{ route('pricing') }}">محصولات نرم‌افزاری</a></li>
                    <li><a href="{{ route('shop.index') }}">فروشگاه</a></li>
                    @if (\Illuminate\Support\Facades\Route::has('education.index'))
                        <li><a href="{{ route('education.index') }}">آموزش‌های ویدیویی</a></li>
                    @endif
                    <li><a href="{{ route('services') }}">خدمات و پشتیبانی</a></li>
                    <li><a href="{{ route('about') }}">درباره ما</a></li>
                    <li><a href="{{ route('contact') }}">تماس با ما</a></li>
                    <li><a href="{{ route('consultation.booking') }}">درخواست مشاوره</a></li>
                    <li><a href="{{ route('affiliate') }}">همکاری در فروش</a></li>
                </ul>
            </div>

            <div>
                <h4>اطلاعات تماس</h4>
                <ul class="kpa-ft__contact">
                    @if($footerPhone !== '')
                        <li><i class="fas fa-phone"></i><a href="tel:{{ preg_replace('/\D+/', '', $footerPhone) }}">{{ $footerPhone }}</a></li>
                    @endif
                    @if($footerEmail !== '')
                        <li><i class="fas fa-envelope"></i><a href="mailto:{{ $footerEmail }}">{{ $footerEmail }}</a></li>
                    @endif
                    @if($footerAddress !== '')
                        <li><i class="fas fa-location-dot"></i><span>{{ $footerAddress }}</span></li>
                    @endif
                </ul>
            </div>

            <div>
                <h4>عضویت در خبرنامه</h4>
                <p class="kpa-ft__news-lead">از اخبار و خدمات جدید باخبر شوید.</p>
                <form method="POST" action="{{ route('newsletter.store') }}" class="kpa-ft__news" onsubmit="var b=this.querySelector('[type=submit]'); if(b){b.disabled=true;}">
                    @csrf
                    <input type="email" name="email" required maxlength="255" placeholder="ایمیل شما" dir="ltr" aria-label="ایمیل خبرنامه">
                    <button type="submit">عضویت</button>
                </form>

                <h4 class="kpa-ft__trust-title">نمادهای اعتماد</h4>
                <x-public.trust-badges />
            </div>
        </div>

        <div class="kpa-ft__bottom">
            <div class="kpa-container kpa-ft__bottom-inner">
                <p>© {{ now()->year }} {{ $footerTitle }}. تمامی حقوق محفوظ است.</p>
                <a href="#main-content" class="kpa-ft__top" aria-label="بازگشت به بالا"><i class="fas fa-arrow-up"></i></a>
            </div>
        </div>
    </footer>

    <x-public.app.bottom-nav />
    <x-public.skeleton.overlay />

    @stack('scripts')
    @include('partials.logout-script')
    <livewire:scripts />

    <script>
        (function () {
            var header = document.getElementById('kpaHeader');

            if (header) {
                var scrollTicking = false;
                var isCollapsed = false;
                var animLocked = false;
                var CLOSE_AT = 56;  // فقط بعد از این مقدار جمع شود
                var OPEN_AT = 8;    // فقط نزدیک بالای صفحه باز شود
                var ANIM_MS = 480;  // هم‌زمان با transition هدر — جلوگیری از قطع وسط انیمیشن

                var setCollapsed = function (next) {
                    if (next === isCollapsed || animLocked) return;
                    isCollapsed = next;
                    animLocked = true;
                    header.classList.toggle('is-scrolled', isCollapsed);
                    window.setTimeout(function () {
                        animLocked = false;
                        // بعد از اتمام انیمیشن، وضعیت را با اسکرول فعلی هم‌تراز کن
                        applyScrollState(true);
                    }, ANIM_MS);
                };

                var applyScrollState = function (fromUnlock) {
                    var y = window.scrollY || window.pageYOffset || 0;
                    if (!isCollapsed && y >= CLOSE_AT) {
                        setCollapsed(true);
                    } else if (isCollapsed && y <= OPEN_AT) {
                        setCollapsed(false);
                    }
                    if (!fromUnlock) scrollTicking = false;
                };

                var onScroll = function () {
                    if (scrollTicking || animLocked) return;
                    scrollTicking = true;
                    window.requestAnimationFrame(function () {
                        applyScrollState(false);
                    });
                };

                // حالت اولیه بدون قفل انیمیشن
                isCollapsed = (window.scrollY || 0) >= CLOSE_AT;
                header.classList.toggle('is-scrolled', isCollapsed);
                window.addEventListener('scroll', onScroll, { passive: true });
            }

            /* ---- Affiliate CTA hang/pendulum (once per full page load; no Livewire/resize replay) ---- */
            (function initAffiliateHang() {
                var started = false;
                /* In-memory only: full reload replays; Livewire morph/navigate does not */
                if (typeof window.__kpaAffiliateHangPlayed === 'undefined') {
                    window.__kpaAffiliateHangPlayed = false;
                }
                /* Drop legacy session lock from earlier builds */
                try { window.sessionStorage.removeItem('kpaAffiliateHangPlayed'); } catch (e) {}

                var getHang = function () {
                    return document.getElementById('kpaAffiliateHang');
                };

                var settleHang = function (hang) {
                    if (!hang) return;
                    hang.classList.remove('is-hanging');
                    hang.classList.add('is-settled');
                };

                var restoreHangState = function () {
                    var hang = getHang();
                    if (!hang) return;
                    if (window.__kpaAffiliateHangPlayed || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
                        settleHang(hang);
                    }
                };

                var begin = function () {
                    if (started) return;
                    var hang = getHang();
                    if (!hang) return;

                    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        settleHang(hang);
                        return;
                    }

                    /* Livewire soft-nav / morph already played this page lifetime */
                    if (window.__kpaAffiliateHangPlayed) {
                        settleHang(hang);
                        return;
                    }

                    started = true;

                    window.setTimeout(function () {
                        hang = getHang();
                        if (!hang || hang.classList.contains('is-hanging') || hang.classList.contains('is-settled')) return;

                        hang.classList.add('is-hanging');
                        window.__kpaAffiliateHangPlayed = true;

                        var onEnterEnd = function (event) {
                            if (event.target !== hang.querySelector('.kpa-sh-affiliate-hang__swing')) return;
                            if (event.animationName !== 'kpa-affiliate-enter') return;
                            settleHang(hang);
                            hang.removeEventListener('animationend', onEnterEnd);
                        };
                        hang.addEventListener('animationend', onEnterEnd);
                    }, 2000);
                };

                var whenHeaderReady = function (cb) {
                    var run = function () {
                        window.requestAnimationFrame(function () {
                            window.requestAnimationFrame(cb);
                        });
                    };
                    if (document.fonts && document.fonts.ready) {
                        document.fonts.ready.then(run).catch(run);
                    } else {
                        run();
                    }
                };

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', function () {
                        whenHeaderReady(begin);
                    });
                } else {
                    whenHeaderReady(begin);
                }

                /* Keep settled state after Livewire morph / navigate — never replay enter */
                document.addEventListener('livewire:navigated', restoreHangState);
                if (window.Livewire && typeof window.Livewire.hook === 'function') {
                    window.Livewire.hook('morph.updated', restoreHangState);
                } else {
                    document.addEventListener('livewire:init', function () {
                        if (window.Livewire && typeof window.Livewire.hook === 'function') {
                            window.Livewire.hook('morph.updated', restoreHangState);
                        }
                    });
                }
            })();

            /* ---- Desktop flyouts (mega + support) — docked outside overflow:hidden ---- */
            var flyouts = document.getElementById('kpaNavFlyouts');
            var flyoutScrim = document.getElementById('kpaNavFlyoutScrim');
            var navCloseTimer = null;

            function syncHeaderBottomVar() {
                if (!header) return;
                var bottom = Math.round(header.getBoundingClientRect().bottom);
                document.documentElement.style.setProperty('--kpa-header-bottom', bottom + 'px');
            }

            function dockNavPanels() {
                if (!flyouts || !header) return;
                document.querySelectorAll('.kpa-mega-panel, .kpa-nav-drop-panel').forEach(function (panel) {
                    if (panel.parentElement !== flyouts) {
                        flyouts.appendChild(panel);
                    }
                });
            }

            function placeSupportPanel(trigger, panel) {
                if (!header || !panel || !trigger) return;
                var triggerRect = trigger.getBoundingClientRect();
                var width = 300;
                var right = Math.max(16, window.innerWidth - triggerRect.right);
                if (right + width > window.innerWidth - 16) {
                    right = Math.max(16, window.innerWidth - width - 16);
                }
                panel.style.position = 'absolute';
                panel.style.top = '0.55rem';
                panel.style.right = right + 'px';
                panel.style.left = 'auto';
                panel.style.width = width + 'px';
                panel.style.maxWidth = Math.min(width, Math.max(0, window.innerWidth - 32)) + 'px';
                panel.style.margin = '0';
            }

            function markFlyoutsOpen(isOpen) {
                if (!flyouts) return;
                flyouts.classList.toggle('is-open', isOpen);
                flyouts.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
                if (flyoutScrim) {
                    if (isOpen) flyoutScrim.removeAttribute('hidden');
                    else flyoutScrim.setAttribute('hidden', '');
                }
                if (header) header.classList.toggle('is-nav-open', isOpen);
                if (isOpen) syncHeaderBottomVar();
            }

            function closeNavFlyouts() {
                clearTimeout(navCloseTimer);
                document.querySelectorAll('.kpa-mega, .kpa-nav-drop').forEach(function (el) {
                    el.classList.remove('is-open');
                });
                document.querySelectorAll('.kpa-mega-trigger, .kpa-nav-drop-trigger').forEach(function (btn) {
                    btn.setAttribute('aria-expanded', 'false');
                });
                document.querySelectorAll('.kpa-mega-panel, .kpa-nav-drop-panel').forEach(function (panel) {
                    panel.classList.remove('is-open');
                    panel.setAttribute('hidden', '');
                });
                markFlyoutsOpen(false);
            }

            function openMega(mega) {
                clearTimeout(navCloseTimer);
                if (!mega.classList.contains('is-open')) {
                    closeNavFlyouts();
                }
                var trigger = mega.querySelector('.kpa-mega-trigger');
                if (!trigger) return;
                var panelId = trigger.getAttribute('aria-controls');
                var panel = panelId ? document.getElementById(panelId) : null;
                mega.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
                if (panel) {
                    panel.classList.add('is-open');
                    panel.removeAttribute('hidden');
                }
                markFlyoutsOpen(true);
            }

            function openSupportDrop(drop) {
                clearTimeout(navCloseTimer);
                if (!drop.classList.contains('is-open')) {
                    closeNavFlyouts();
                }
                var trigger = drop.querySelector('.kpa-nav-drop-trigger');
                var panel = document.getElementById('kpaSupportPanel');
                if (!trigger || !panel) return;
                placeSupportPanel(trigger, panel);
                drop.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
                panel.classList.add('is-open');
                panel.removeAttribute('hidden');
                markFlyoutsOpen(true);
            }

            function scheduleNavClose() {
                clearTimeout(navCloseTimer);
                navCloseTimer = setTimeout(closeNavFlyouts, 220);
            }

            dockNavPanels();
            syncHeaderBottomVar();
            window.addEventListener('scroll', syncHeaderBottomVar, { passive: true });

            if (flyoutScrim) {
                flyoutScrim.addEventListener('click', function () {
                    closeNavFlyouts();
                });
            }

            document.querySelectorAll('.kpa-mega').forEach(function (mega) {
                var trigger = mega.querySelector('.kpa-mega-trigger');
                if (!trigger) return;
                var panelId = trigger.getAttribute('aria-controls');
                var panel = panelId ? document.getElementById(panelId) : null;

                trigger.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (mega.classList.contains('is-open')) closeNavFlyouts();
                    else openMega(mega);
                });

                mega.addEventListener('mouseenter', function () { openMega(mega); });
                mega.addEventListener('mouseleave', scheduleNavClose);

                if (panel) {
                    panel.addEventListener('mouseenter', function () {
                        clearTimeout(navCloseTimer);
                        openMega(mega);
                    });
                    panel.addEventListener('mouseleave', scheduleNavClose);
                }
            });

            document.querySelectorAll('.kpa-nav-drop').forEach(function (drop) {
                var trigger = drop.querySelector('.kpa-nav-drop-trigger');
                var panel = document.getElementById('kpaSupportPanel');
                if (!trigger) return;

                trigger.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (drop.classList.contains('is-open')) closeNavFlyouts();
                    else openSupportDrop(drop);
                });

                drop.addEventListener('mouseenter', function () { openSupportDrop(drop); });
                drop.addEventListener('mouseleave', scheduleNavClose);

                if (panel) {
                    panel.addEventListener('mouseenter', function () {
                        clearTimeout(navCloseTimer);
                        openSupportDrop(drop);
                    });
                    panel.addEventListener('mouseleave', scheduleNavClose);
                }
            });

            window.addEventListener('resize', function () {
                var openDrop = document.querySelector('.kpa-nav-drop.is-open');
                if (openDrop) {
                    var t = openDrop.querySelector('.kpa-nav-drop-trigger');
                    var p = document.getElementById('kpaSupportPanel');
                    if (t && p) placeSupportPanel(t, p);
                }
            });

            document.querySelectorAll('.kpa-mega-mobile-trigger').forEach(function (trigger) {
                var panelId = trigger.getAttribute('aria-controls');
                var panel = panelId ? document.getElementById(panelId) : null;
                if (!panel) return;

                trigger.addEventListener('click', function () {
                    var open = !panel.classList.contains('is-open');
                    document.querySelectorAll('.kpa-mega-mobile-panel').forEach(function (p) {
                        p.classList.remove('is-open');
                    });
                    document.querySelectorAll('.kpa-mega-mobile-trigger').forEach(function (t) {
                        t.classList.remove('is-open');
                        t.setAttribute('aria-expanded', 'false');
                    });
                    if (open) {
                        panel.classList.add('is-open');
                        trigger.classList.add('is-open');
                        trigger.setAttribute('aria-expanded', 'true');
                    }
                });
            });

            document.addEventListener('click', function (event) {
                if (!event.target.closest('.kpa-mega, .kpa-nav-drop, .kpa-mega-panel, .kpa-nav-drop-panel, #kpaNavFlyouts')) {
                    closeNavFlyouts();
                }

                if (isSearchOpen() && searchWrap && !searchWrap.contains(event.target)) {
                    closeSearch();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;
                setHidden(menu, true);
                closeSearch();
                closeNavFlyouts();
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
                if (icon) {
                    icon.classList.add('fa-bars');
                    icon.classList.remove('fa-xmark');
                }
            });

            document.addEventListener('livewire:init', function () {
                Livewire.on('header-search-close', function () {
                    closeSearch();
                });
            });
        })();
    </script>
</body>
</html>

<style>
    /* Scoped styles for the public layout only (kpa- prefix) */
    .kpa-nav-link {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.55rem 0.85rem;
        color: #fff;
        font-weight: 800;
        font-size: 0.9rem;
        text-decoration: none;
        border-radius: 999px;
        background: transparent;
        border: 0;
        cursor: pointer;
        font-family: inherit;
        white-space: nowrap;
        transition: color 0.16s ease, background 0.16s ease;
    }

    .kpa-nav-link:hover {
        color: #B2D235;
        background: rgb(255 255 255 / 0.1);
    }

    .kpa-nav-link.is-active {
        color: #B2D235;
        background: rgb(255 255 255 / 0.12);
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

    /* ===== Products mega menu (header) — panel styles live in site-header.css ===== */
    .kpa-mega {
        position: static;
        display: inline-flex;
    }

    .kpa-mega .kpa-mega-caret,
    .kpa-nav-drop .kpa-mega-caret {
        margin-inline-start: 0.35rem;
        transition: transform 0.18s ease;
    }

    .kpa-mega.is-open .kpa-mega-caret,
    .kpa-nav-drop.is-open .kpa-mega-caret {
        transform: rotate(180deg);
    }

    .kpa-mega .kpa-mega-trigger,
    .kpa-nav-drop .kpa-nav-drop-trigger {
        width: auto;
        font-family: inherit;
        border: 0;
        background: none;
        cursor: pointer;
    }

    .kpa-mega.is-open .kpa-mh__link,
    .kpa-nav-drop.is-open .kpa-mh__link {
        color: #B2D235;
    }

    .kpa-mega-footer {
        display: flex;
        justify-content: flex-end;
        padding-bottom: 1.1rem;
        border-top: 1px solid var(--kpa-border);
        margin-top: -0.25rem;
        padding-top: 0.85rem;
    }

    .kpa-mega-footer__cta {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.84rem;
        font-weight: 800;
        color: var(--kpa-green-dark);
        text-decoration: none;
    }

    .kpa-mega-footer__cta:hover { color: var(--kpa-gold-deep, #93B029); }

    .kpa-mega-mobile-item--cta {
        margin-top: 0.35rem;
        font-weight: 800;
        color: var(--kpa-green-dark) !important;
        border-top: 1px dashed var(--kpa-border);
        border-radius: 0 !important;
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

    .kpa-mh__mobile .kpa-mega-mobile-trigger {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        text-align: right;
    }

    .kpa-mh__mobile .kpa-mega-mobile-group-title {
        color: #93B029;
    }

    .kpa-mh__mobile .kpa-mega-mobile-item--cta {
        background: rgb(214 168 73 / 0.16);
        color: #F7FBF9 !important;
        border-top: 0;
        border-radius: 0.6rem !important;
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
