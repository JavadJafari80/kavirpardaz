@php
    use App\Helpers\SettingsHelper;
    use App\Helpers\FormatHelper;
    use App\View\Components\Admin\SideBar;

    $authUser = auth()->user();
    $currentFullUri = trim(request()->getRequestUri(), '/');
@endphp

<div x-data="kpShell" class="kp-shell"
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
                @foreach($AdminSections as $mainSection)
                    @php
                        $hasChildren = $mainSection->subsections->isNotEmpty();
                        $isMainActive = false;
                        foreach ($mainSection->subsections as $sub) {
                            if (SideBar::matchesLink($sub->link, $currentFullUri)) {
                                $isMainActive = true;
                                break;
                            }
                        }
                        $sectionKey = 'sec-'.$mainSection->id;
                    @endphp
                    <li class="kp-nav-item {{ $isMainActive ? 'is-active' : '' }}"
                        :class="open.includes('{{ $sectionKey }}') ? 'is-open' : ''">
                        @if($hasChildren)
                            <button type="button" class="kp-nav-link" @click="toggleSection('{{ $sectionKey }}')">
                                <i class="{{ $mainSection->icon }} kp-nav-icon"></i>
                                <span class="kp-nav-text">{{ $mainSection->name }}</span>
                                <i class="fas fa-chevron-down kp-nav-chevron"></i>
                            </button>
                        @else
                            <a href="{{ url(optional($mainSection->subsections->first())->link ?: route('admin.dashboard')) }}" class="kp-nav-link">
                                <i class="{{ $mainSection->icon }} kp-nav-icon"></i>
                                <span class="kp-nav-text">{{ $mainSection->name }}</span>
                            </a>
                        @endif

                        @if($hasChildren)
                            <ul class="kp-nav-sub">
                                @foreach($mainSection->subsections as $subSection)
                                    @php
                                        $activeSub = SideBar::matchesLink($subSection->link, $currentFullUri);
                                        $subLink = $subSection->link;
                                    @endphp
                                    <li>
                                        <a href="{{ $subLink ? url($subLink) : '#' }}"
                                           class="{{ $activeSub ? 'is-active' : '' }}"
                                           @if($activeSub) aria-current="page" @endif>
                                            @if($subSection->icon)
                                                <i class="{{ $subSection->icon }}"></i>
                                            @endif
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
            <a href="{{ route('contact') }}" target="_blank" rel="noopener" class="kp-nav-link">
                <i class="fas fa-circle-question kp-nav-icon"></i>
                <span class="kp-nav-text">راهنما و پشتیبانی</span>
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
                        <a href="{{ $crumb['sectionUrl'] ?? route('admin.dashboard') }}">{{ $crumb['section'] ?? 'خانه' }}</a>
                        @if($crumb['subsection'])
                            <i class="fas fa-chevron-left sep"></i>
                            <span>{{ $crumb['subsection'] }}</span>
                        @endif
                    </nav>
                    <h1 class="kp-topbar__title">{{ $crumb['title'] }}</h1>
                </div>
            </div>

            <div class="kp-topbar__actions">
                {{-- جستجوی سراسری (موبایل: پنهان) --}}
                <livewire:admin.components.global-search wire:key="global-search" />

                {{-- اقدام سریع --}}
                @php
                    $quickActions = [];
                    if ($authUser && $authUser->canAccessAdminPath('admin/crm/orders')) {
                        $quickActions[] = ['label' => 'سفارش جدید', 'route' => route('admin.crm.orders'), 'icon' => 'fas fa-shopping-cart'];
                    }
                    if ($authUser && $authUser->canAccessAdminPath('admin/crm/quotes')) {
                        $quickActions[] = ['label' => 'پیش‌فاکتور جدید', 'route' => route('admin.crm.quotes'), 'icon' => 'fas fa-file-invoice-dollar'];
                    }
                    if ($authUser && $authUser->canAccessAdminPath('admin/crm/customers/create')) {
                        $quickActions[] = ['label' => 'مشتری جدید', 'route' => route('admin.crm.customers.create'), 'icon' => 'fas fa-user-plus'];
                    }
                    if ($authUser && $authUser->canAccessAdminPath('admin/users/create')) {
                        $quickActions[] = ['label' => 'کاربر جدید', 'route' => route('admin.users.create'), 'icon' => 'fas fa-user-shield'];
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

                {{-- اعلان‌ها --}}
                <livewire:admin.components.notifications-panel wire:key="notifications-panel" />

                {{-- منوی کاربر --}}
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
                        <a href="{{ route('logout') }}" class="is-logout"
                           onclick="event.preventDefault(); document.getElementById('kp-logout-form').submit();">
                            <i class="fas fa-arrow-right-from-bracket"></i>
                            <span>خروج از حساب</span>
                        </a>
                        <form id="kp-logout-form" action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
                    </div>
                </div>
            </div>
        </header>

        {{-- محتوای صفحه — از master تزریق می‌شود --}}
        <main class="dashboard-content-box" style="flex:1 1 auto;">
            {{ $slot }}
        </main>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('kpShell', () => ({
            collapsed: localStorage.getItem('kp-sidebar-collapsed') === '1',
            mobileOpen: false,
            open: JSON.parse(localStorage.getItem('kp-menu-open') || '[]'),
            isMobile: window.matchMedia('(max-width: 1023.98px)').matches,
            init() {
                window.addEventListener('resize', () => {
                    this.isMobile = window.matchMedia('(max-width: 1023.98px)').matches;
                });
            },
            toggleCollapse() {
                this.collapsed = !this.collapsed;
                localStorage.setItem('kp-sidebar-collapsed', this.collapsed ? '1' : '0');
            },
            toggleSection(key) {
                const index = this.open.indexOf(key);
                if (index >= 0) {
                    this.open.splice(index, 1);
                } else {
                    this.open.push(key);
                }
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
