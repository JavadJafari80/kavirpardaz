@php
    use Packages\Settings\Helpers\SettingsHelper;
    use App\Helpers\FormatHelper;
    use App\View\Components\Admin\SideBar;

    $authUser = auth()->user();
    $currentFullUri = trim(request()->getRequestUri(), '/');

    $activeSectionKeys = [];
    foreach ($AdminSections as $section) {
        foreach ($section->subsections as $sub) {
            if (SideBar::matchesLink($sub->link, $currentFullUri)) {
                $activeSectionKeys[] = 'sec-'.$section->id;
                break;
            }
        }
    }
@endphp

<div x-data="kpShell(@js($activeSectionKeys))" class="kp-shell"
     :class="[collapsed && !isMobile ? 'is-collapsed' : '', mobileOpen ? 'is-mobile-open' : '']"
     id="kp-shell">

    {{-- ================= سایدبار ================= --}}
    <aside class="kp-sidebar" id="kp-sidebar" wire:ignore>
        <a href="{{ route('admin.dashboard') }}" class="kp-sidebar__brand" aria-label="داشبورد کویر پرداز ارگ">
            <span class="kp-sidebar__symbol">
                @if(SettingsHelper::get('logo_admin') && Storage::disk('public')->exists(SettingsHelper::get('logo_admin')))
                    <img src="{{ Storage::url(SettingsHelper::get('logo_admin')) }}" alt="لوگوی پنل">
                @else
                    <i class="fas fa-mountain-city" style="font-size:17px;"></i>
                @endif
            </span>
            <span class="kp-sidebar__brand-text">
                <span class="kp-sidebar__brand-name">کویر پرداز ارگ</span>
                <span class="kp-sidebar__brand-sub">پنل مدیریت</span>
            </span>
        </a>

        <nav class="kp-sidebar__nav" aria-label="منوی اصلی">
            <ul class="kp-nav-list">
                @php $previousGroup = null; @endphp
                @foreach($AdminSections as $mainSection)
                    @php
                        $subs = $mainSection->subsections;
                        $hasChildren = $subs->count() > 1;
                        $isDirect = $subs->count() === 1;
                        $isMainActive = false;
                        foreach ($subs as $sub) {
                            if (SideBar::matchesLink($sub->link, $currentFullUri)) {
                                $isMainActive = true;
                                break;
                            }
                        }
                        $sectionKey = 'sec-'.$mainSection->id;
                        $sectionLabel = $mainSection->name === 'سخت‌افزار' ? 'فروشگاه' : $mainSection->name;
                        $group = SideBar::sectionGroup($mainSection->name);
                        $directLink = $isDirect ? url($subs->first()->link) : null;
                    @endphp

                    @if($group && $group !== $previousGroup)
                        <li class="kp-nav-group" aria-hidden="true">
                            <span class="kp-nav-label">{{ $group }}</span>
                        </li>
                        @php $previousGroup = $group; @endphp
                    @elseif(! $group)
                        @php $previousGroup = null; @endphp
                    @endif

                    <li class="kp-nav-item {{ $isMainActive ? 'is-active' : '' }}"
                        :class="open.includes('{{ $sectionKey }}') ? 'is-open' : ''"
                        @if($isMainActive) data-active-section="1" @endif>
                        @if($isDirect)
                            <a href="{{ $directLink }}" class="kp-nav-link {{ $isMainActive ? 'is-current' : '' }}"
                               @if($isMainActive) aria-current="page" @endif>
                                <i class="{{ $mainSection->icon }} kp-nav-icon"></i>
                                <span class="kp-nav-text">{{ $sectionLabel }}</span>
                            </a>
                        @elseif($hasChildren)
                            <button type="button" class="kp-nav-link" @click="toggleSection('{{ $sectionKey }}')"
                                    :aria-expanded="open.includes('{{ $sectionKey }}').toString()">
                                <i class="{{ $mainSection->icon }} kp-nav-icon"></i>
                                <span class="kp-nav-text">{{ $sectionLabel }}</span>
                                <span class="kp-nav-count">{{ $subs->count() }}</span>
                                <i class="fas fa-chevron-down kp-nav-chevron"></i>
                            </button>
                            <ul class="kp-nav-sub">
                                @foreach($subs as $subSection)
                                    @php
                                        $activeSub = SideBar::matchesLink($subSection->link, $currentFullUri);
                                    @endphp
                                    <li>
                                        <a href="{{ $subSection->link ? url($subSection->link) : '#' }}"
                                           class="{{ $activeSub ? 'is-active' : '' }}"
                                           @if($activeSub) aria-current="page" @endif>
                                            <span>{{ $subSection->name }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="kp-sidebar__footer">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="kp-nav-link">
                <i class="fas fa-globe kp-nav-icon"></i>
                <span class="kp-nav-text">مشاهده سایت</span>
            </a>
            <button type="button" class="kp-nav-link" @click="toggleCollapse()" x-show="!isMobile" aria-label="جمع‌کردن منو">
                <i class="fas fa-bars-staggered kp-nav-icon"></i>
                <span class="kp-nav-text">جمع‌کردن منو</span>
            </button>
        </div>
    </aside>

    <div class="kp-mobile-overlay" @click="closeMobile()"></div>

    {{-- ================= ناحیه محتوا ================= --}}
    <div class="kp-content">

        {{-- هدر --}}
        <header class="kp-topbar">
            <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                <button type="button" class="kp-topbar__mobile" @click="mobileOpen = true" aria-label="بازکردن منو">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="kp-topbar__titles">
                    <nav class="kp-topbar__crumb" aria-label="مسیر راهنما">
                        <a href="{{ $crumb['sectionUrl'] ?? route('admin.dashboard') }}">{{ ($crumb['section'] ?? null) === 'سخت‌افزار' ? 'فروشگاه' : ($crumb['section'] ?? 'خانه') }}</a>
                        @if($crumb['subsection'])
                            <i class="fas fa-chevron-left sep"></i>
                            <span>{{ $crumb['subsection'] }}</span>
                        @endif
                    </nav>
                    <h1 class="kp-topbar__title">{{ $crumb['title'] }}</h1>
                </div>
            </div>

            <div class="kp-topbar__actions">
                <livewire:admin.components.global-search wire:key="global-search" />

                @php
                    $quickActions = [];
                    if ($authUser && $authUser->canAccessAdminPath('admin/crm/orders')) {
                        $quickActions[] = ['label' => 'سفارش نرم‌افزار', 'route' => route('admin.crm.orders'), 'icon' => 'fas fa-shopping-cart'];
                    }
                    if ($authUser && $authUser->canAccessAdminPath('admin/store/products')) {
                        $quickActions[] = ['label' => 'محصول فروشگاه', 'route' => route('store.products.create'), 'icon' => 'fas fa-microchip'];
                    }
                    if ($authUser && $authUser->canAccessAdminPath('admin/crm/quotes')) {
                        $quickActions[] = ['label' => 'پیش‌فاکتور جدید', 'route' => route('admin.crm.quotes'), 'icon' => 'fas fa-file-invoice-dollar'];
                    }
                    if ($authUser && $authUser->canAccessAdminPath('admin/crm/customers/create')) {
                        $quickActions[] = ['label' => 'مشتری جدید', 'route' => route('admin.crm.customers.create'), 'icon' => 'fas fa-user-plus'];
                    }
                @endphp
                @if(count($quickActions))
                    <div class="kp-quick-wrap" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button type="button" class="kp-quick-btn" @click="open = !open">
                            <i class="fas fa-plus"></i>
                            <span>اقدام سریع</span>
                        </button>
                        <div class="kp-quick-menu" x-show="open" x-transition.opacity.duration.150ms x-cloak>
                            @foreach($quickActions as $action)
                                <a href="{{ $action['route'] }}">
                                    <i class="{{ $action['icon'] }}"></i>
                                    <span>{{ $action['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <livewire:admin.components.notifications-panel wire:key="notifications-panel" />

                @php $firstRole = $authUser->getAllRoles()->first()?->role_name ?? 'بدون نقش'; @endphp
                <div class="kp-user-wrap" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button" class="kp-user-btn" @click="open = !open">
                        <span class="kp-user-meta">
                            <span class="kp-user-name">{{ $authUser->name }}</span>
                            <span class="kp-user-role">{{ $firstRole }}</span>
                        </span>
                        <span class="kp-user-avatar">{{ FormatHelper::initialLetter($authUser->name) }}</span>
                    </button>
                    <div class="kp-user-menu" x-show="open" x-transition.opacity.duration.150ms x-cloak>
                        <div class="kp-user-menu__head">
                            <strong>{{ $authUser->name }}</strong>
                            <span>{{ $authUser->email }}</span>
                        </div>
                        <a href="{{ route('admin.profile') }}">
                            <i class="far fa-circle-user"></i>
                            <span>پروفایل من</span>
                        </a>
                        <a href="{{ route('home') }}" target="_blank" rel="noopener">
                            <i class="fas fa-globe"></i>
                            <span>مشاهده وب‌سایت</span>
                        </a>
                        <button type="submit" form="kp-logout-form" class="is-logout" @click="open = false">
                            <i class="fas fa-arrow-right-from-bracket"></i>
                            <span>خروج از حساب</span>
                        </button>
                    </div>
                    {{-- Outside x-show so Alpine hide cannot block submit; token synced via kpLogout helper. --}}
                    <form id="kp-logout-form" class="kp-logout-form" data-kp-logout action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
                </div>
            </div>
        </header>

        <main class="dashboard-content-box" style="flex:1 1 auto;">
            {{ $slot }}
        </main>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('kpShell', (activeKeys = []) => ({
            collapsed: localStorage.getItem('kp-sidebar-collapsed') === '1',
            mobileOpen: false,
            open: [],
            isMobile: window.matchMedia('(max-width: 1023.98px)').matches,
            init() {
                const saved = JSON.parse(localStorage.getItem('kp-menu-open') || '[]');
                const actives = Array.isArray(activeKeys) ? activeKeys : [];
                // فقط بخش فعال فعلی باز باشد تا منو شلوغ نشود
                this.open = actives.length ? [actives[0]] : (saved.length ? [saved[0]] : []);

                window.addEventListener('resize', () => {
                    this.isMobile = window.matchMedia('(max-width: 1023.98px)').matches;
                });

                // بعد از باز شدن زیرمنوی فعال، سایدبار را به آیتم جاری ببر
                this.$nextTick(() => this.scrollToActive());
            },
            scrollToActive() {
                const nav = this.$el.querySelector('.kp-sidebar__nav');
                if (!nav || this.collapsed) {
                    return;
                }

                const run = () => {
                    const active = nav.querySelector('[aria-current="page"], .kp-nav-sub a.is-active, .kp-nav-link.is-current');
                    if (!active) {
                        return;
                    }

                    const navRect = nav.getBoundingClientRect();
                    const activeRect = active.getBoundingClientRect();
                    const padding = 18;
                    const fullyVisible =
                        activeRect.top >= navRect.top + padding &&
                        activeRect.bottom <= navRect.bottom - padding;

                    if (fullyVisible) {
                        return;
                    }

                    const target =
                        nav.scrollTop +
                        (activeRect.top - navRect.top) -
                        (nav.clientHeight / 2) +
                        (activeRect.height / 2);

                    nav.scrollTo({
                        top: Math.max(0, target),
                        behavior: 'smooth',
                    });
                };

                // صبر برای اعمال is-open و باز شدن زیرمنو (max-height)
                requestAnimationFrame(() => {
                    setTimeout(run, 320);
                });
            },
            toggleCollapse() {
                this.collapsed = !this.collapsed;
                localStorage.setItem('kp-sidebar-collapsed', this.collapsed ? '1' : '0');
            },
            toggleSection(key) {
                // آکاردئون: همزمان فقط یک بخش باز
                this.open = this.open.includes(key) ? [] : [key];
                localStorage.setItem('kp-menu-open', JSON.stringify(this.open));
            },
            closeMobile() {
                this.mobileOpen = false;
            },
        }));
    });

    document.addEventListener('livewire:init', () => {
        Livewire.on('body-class-toggle', ({ class: className, add }) => {
            document.body.classList.toggle(className, !!add);
        });
    });
</script>

<style>
    @media (max-width: 1023.98px) {
        .kp-shell.is-mobile-open .kp-sidebar { transform: translateX(0); }
        .kp-shell.is-mobile-open .kp-mobile-overlay { display: block; }
    }
    [x-cloak] { display: none !important; }
</style>
