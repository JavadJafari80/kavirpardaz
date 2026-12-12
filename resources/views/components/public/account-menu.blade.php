@php
    use App\Helpers\FormatHelper;
    use Packages\Consultation\Models\ConsultationReservation;
    use App\Models\UserNotification;
    use Illuminate\Support\Facades\Auth;

    /**
     * منوی حساب کاربری هدر سایت — نقطه دسترسی یکپارچه به پنل کاربری.
     *
     * variant:
     *   desktop → dropdown با تریگر دکمه
     *   mobile  → بلاک آکاردئونی داخل منوی موبایل هدر
     *
     * همه لینک‌ها به صفحات واقعی پنل کاربری متصل‌اند.
     * بخش «مدیریت» فقط با نقش واقعی (role_type != user) نمایش داده می‌شود.
     */
    $user = Auth::user();
    $unreadNotifications = 0;
    $upcomingSessions = 0;

    if ($user) {
        // دو کوئری count بهینه — فقط برای کاربر واردشده
        $unreadNotifications = UserNotification::query()
            ->where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        $upcomingSessions = ConsultationReservation::query()
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if (! empty($user->phone)) {
                    $q->orWhereHas('customer', fn ($c) => $c->where('mobile', $user->phone));
                }
            })
            ->where('status', ConsultationReservation::STATUS_CONFIRMED)
            ->where('starts_at', '>=', now())
            ->count();
    }

    $contactName = $user ? trim($user->name.' '.($user->last_name ?? '')) : '';
    $contactInfo = $user ? ($user->email ?: ($user->phone ? FormatHelper::faNum($user->phone) : '')) : '';

    $menuLinks = $user ? [
        ['route' => 'account.dashboard', 'icon' => 'fas fa-house', 'label' => 'داشبورد من'],
        ['route' => 'account.orders', 'icon' => 'fas fa-cart-shopping', 'label' => 'سفارش‌های من'],
        ['route' => 'account.consultations', 'icon' => 'far fa-calendar-check', 'label' => 'مشاوره‌های من'],
        ['route' => 'consultation.booking', 'icon' => 'far fa-calendar-plus', 'label' => 'رزرو مشاوره جدید'],
        ['route' => 'account.payments', 'icon' => 'fas fa-credit-card', 'label' => 'پرداخت‌ها و تراکنش‌ها'],
        ['route' => 'account.wallet', 'icon' => 'fas fa-wallet', 'label' => 'کیف پول من'],
        ['route' => 'account.invoices', 'icon' => 'far fa-file-lines', 'label' => 'پیش‌فاکتورهای من'],
        ['route' => 'account.notifications', 'icon' => 'far fa-bell', 'label' => 'اعلان‌ها و پیام‌ها', 'badge' => $unreadNotifications],
        ['route' => 'account.profile', 'icon' => 'far fa-id-badge', 'label' => 'اطلاعات حساب کاربری'],
        ['route' => 'account.support', 'icon' => 'far fa-circle-question', 'label' => 'پشتیبانی و درخواست‌ها'],
    ] : [];

    $isAdmin = $user && $user->isAdmin();
    $uid = 'am-'.uniqid();
@endphp

@if (in_array($variant, ['desktop', 'nav'], true))
    <div class="kpa-am {{ $uid }} {{ $variant === 'nav' ? 'kpa-am--nav' : '' }}" data-variant="{{ $variant }}">
        @if($user)
            @if($variant === 'nav')
                <button type="button" class="kpa-am__artifact-btn" aria-expanded="false" aria-haspopup="true" data-am-toggle aria-label="حساب کاربری">
                    <svg class="kpa-am__artifact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M5 20c1.5 -3.5 4.5 -5 7 -5s5.5 1.5 7 5"/>
                    </svg>
                    <span class="kpa-am__artifact-name">{{ $user->name }}</span>
                    <i class="fas fa-chevron-down kpa-am__chevron" aria-hidden="true"></i>
                </button>
            @else
                <button type="button" class="kpa-am__trigger" aria-expanded="false" aria-haspopup="true" data-am-toggle>
                    <span class="kpa-am__avatar">{{ FormatHelper::initialLetter($user->name) }}</span>
                    <span class="kpa-am__name">{{ \Illuminate\Support\Str::limit($user->name, 14) }}</span>
                    <i class="fas fa-chevron-down kpa-am__chevron"></i>
                </button>
            @endif

            <div class="kpa-am__panel" data-am-panel data-am-owner="{{ $uid }}" hidden>
                <div class="kpa-am__head">
                    <span class="kpa-am__avatar kpa-am__avatar--lg">{{ FormatHelper::initialLetter($user->name) }}</span>
                    <span class="kpa-am__meta">
                        <b>{{ $contactName }}</b>
                        @if($contactInfo)
                            <small>{{ $contactInfo }}</small>
                        @endif
                    </span>
                </div>

                <div class="kpa-am__stats">
                    <a href="{{ route('account.notifications') }}" class="kpa-am__stat">
                        <i class="far fa-bell"></i>
                        <span class="kpa-am__stat-num">{{ FormatHelper::faNum($unreadNotifications) }}</span>
                        <span class="kpa-am__stat-label">اعلان خوانده‌نشده</span>
                    </a>
                    <a href="{{ route('account.consultations') }}" class="kpa-am__stat">
                        <i class="far fa-calendar-check"></i>
                        <span class="kpa-am__stat-num">{{ FormatHelper::faNum($upcomingSessions) }}</span>
                        <span class="kpa-am__stat-label">جلسه آینده</span>
                    </a>
                </div>

                <div class="kpa-am__links">
                    @foreach($menuLinks as $link)
                        <a href="{{ route($link['route']) }}" class="kpa-am__link" data-am-close>
                            <i class="{{ $link['icon'] }}"></i>
                            <span>{{ $link['label'] }}</span>
                            @if(isset($link['badge']) && $link['badge'] > 0)
                                <span class="kpa-am__badge">{{ FormatHelper::faNum(min($link['badge'], 9)) }}{{ $link['badge'] > 9 ? '+' : '' }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>

                @if($isAdmin)
                    <div class="kpa-am__admin">
                        <div class="kpa-am__admin-label">مدیریت</div>
                        <a href="{{ route('admin.dashboard') }}" class="kpa-am__link kpa-am__link--admin" data-am-close>
                            <i class="fas fa-gauge-high"></i>
                            <span>ورود به پنل مدیریت</span>
                        </a>
                    </div>
                @endif

                <div class="kpa-am__foot">
                    <form method="POST" action="{{ route('logout') }}" data-kp-logout>
                        @csrf
                        <button type="submit" class="kpa-am__logout">
                            <i class="fas fa-arrow-right-from-bracket"></i>
                            <span>خروج از حساب</span>
                        </button>
                    </form>
                </div>
            </div>
        @else
            @if($variant === 'nav')
                <button type="button" class="kpa-am__artifact-btn" aria-expanded="false" aria-haspopup="true" data-am-toggle aria-label="ورود / ثبت‌نام">
                    <svg class="kpa-am__artifact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M5 20c1.5 -3.5 4.5 -5 7 -5s5.5 1.5 7 5"/>
                    </svg>
                    <span class="kpa-am__artifact-name">ورود / ثبت‌نام</span>
                    <i class="fas fa-chevron-down kpa-am__chevron" aria-hidden="true"></i>
                </button>
            @else
                <button type="button" class="kpa-am__trigger" aria-expanded="false" aria-haspopup="true" data-am-toggle>
                    <span class="kpa-am__avatar kpa-am__avatar--guest"><i class="fas fa-user"></i></span>
                    <span class="kpa-am__name">حساب کاربری</span>
                    <i class="fas fa-chevron-down kpa-am__chevron"></i>
                </button>
            @endif
            <div class="kpa-am__panel" data-am-panel data-am-owner="{{ $uid }}" hidden>
                <div class="kpa-am__links">
                    <a href="{{ route('login') }}" class="kpa-am__link" data-am-close><i class="fas fa-right-to-bracket"></i><span>ورود به حساب</span></a>
                    <a href="{{ route('register') }}" class="kpa-am__link" data-am-close><i class="fas fa-user-plus"></i><span>ثبت‌نام</span></a>
                    <a href="{{ route('consultation.booking') }}" class="kpa-am__link" data-am-close><i class="far fa-calendar-plus"></i><span>ثبت درخواست مشاوره</span></a>
                </div>
            </div>
        @endif
    </div>
@else
    {{-- ===== نسخه موبایل: بلاک آکاردئونی داخل منوی موبایل هدر ===== --}}
    <div class="kpa-am kpa-am--mobile {{ $uid }}">
        @if($user)
            <button type="button" class="kpa-am__mtrigger" data-am-toggle aria-expanded="false">
                <span class="kpa-am__avatar">{{ FormatHelper::initialLetter($user->name) }}</span>
                <span class="kpa-am__meta">
                    <b>{{ $contactName }}</b>
                    @if($contactInfo)<small>{{ $contactInfo }}</small>@endif
                </span>
                <i class="fas fa-chevron-down kpa-am__chevron"></i>
            </button>

            <div class="kpa-am__mpanel" data-am-panel hidden>
                <div class="kpa-am__stats">
                    <a href="{{ route('account.notifications') }}" class="kpa-am__stat">
                        <i class="far fa-bell"></i>
                        <span class="kpa-am__stat-num">{{ FormatHelper::faNum($unreadNotifications) }}</span>
                        <span class="kpa-am__stat-label">اعلان</span>
                    </a>
                    <a href="{{ route('account.consultations') }}" class="kpa-am__stat">
                        <i class="far fa-calendar-check"></i>
                        <span class="kpa-am__stat-num">{{ FormatHelper::faNum($upcomingSessions) }}</span>
                        <span class="kpa-am__stat-label">جلسه آینده</span>
                    </a>
                </div>
                <div class="kpa-am__links">
                    @foreach($menuLinks as $link)
                        <a href="{{ route($link['route']) }}" class="kpa-am__link" data-am-close>
                            <i class="{{ $link['icon'] }}"></i>
                            <span>{{ $link['label'] }}</span>
                            @if(isset($link['badge']) && $link['badge'] > 0)
                                <span class="kpa-am__badge">{{ FormatHelper::faNum(min($link['badge'], 9)) }}{{ $link['badge'] > 9 ? '+' : '' }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
                @if($isAdmin)
                    <div class="kpa-am__admin">
                        <div class="kpa-am__admin-label">مدیریت</div>
                        <a href="{{ route('admin.dashboard') }}" class="kpa-am__link kpa-am__link--admin" data-am-close>
                            <i class="fas fa-gauge-high"></i>
                            <span>ورود به پنل مدیریت</span>
                        </a>
                    </div>
                @endif
                <div class="kpa-am__foot">
                    <form method="POST" action="{{ route('logout') }}" data-kp-logout>
                        @csrf
                        <button type="submit" class="kpa-am__logout">
                            <i class="fas fa-arrow-right-from-bracket"></i>
                            <span>خروج از حساب</span>
                        </button>
                    </form>
                </div>
            </div>
        @else
            <button type="button" class="kpa-am__mtrigger" data-am-toggle aria-expanded="false">
                <span class="kpa-am__avatar kpa-am__avatar--guest"><i class="fas fa-user"></i></span>
                <span class="kpa-am__meta"><b>حساب کاربری</b></span>
                <i class="fas fa-chevron-down kpa-am__chevron"></i>
            </button>
            <div class="kpa-am__mpanel" data-am-panel hidden>
                <div class="kpa-am__links">
                    <a href="{{ route('login') }}" class="kpa-am__link" data-am-close><i class="fas fa-right-to-bracket"></i><span>ورود به حساب</span></a>
                    <a href="{{ route('register') }}" class="kpa-am__link" data-am-close><i class="fas fa-user-plus"></i><span>ثبت‌نام</span></a>
                    <a href="{{ route('consultation.booking') }}" class="kpa-am__link" data-am-close><i class="far fa-calendar-plus"></i><span>ثبت درخواست مشاوره</span></a>
                </div>
            </div>
        @endif
    </div>
@endif

<style>
    .kpa-am { position: relative; direction: rtl; font-family: inherit; }
    /* تریگر هدر دسکتاپ — کادر RTL: آیکون کاربر | نام | chevron */
    .kpa-am__artifact-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        max-width: min(11.5rem, 32vw);
        min-width: 0;
        padding: 0.38rem 0.6rem;
        border: 1px solid rgb(4 37 48 / 0.14);
        border-radius: 0.55rem;
        background: #fff;
        box-shadow: 0 1px 2px rgb(4 37 48 / 0.04);
        cursor: pointer;
        font-family: inherit;
        font-size: 0.8125rem;
        font-weight: 700;
        line-height: 1.2;
        color: #042530;
        transition:
            color 0.18s ease,
            background-color 0.18s ease,
            border-color 0.18s ease,
            box-shadow 0.18s ease;
    }
    .kpa-am__artifact-icon {
        width: 1.05rem;
        height: 1.05rem;
        flex: 0 0 auto;
        color: #076E57;
    }
    .kpa-am__artifact-name {
        min-width: 0;
        flex: 1 1 auto;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        text-align: right;
    }
    .kpa-am__artifact-btn .kpa-am__chevron {
        flex: 0 0 auto;
        font-size: 0.62rem;
        color: #758078;
        transition: transform 0.2s ease, color 0.18s ease;
    }
    .kpa-am__artifact-btn:hover {
        color: #042530;
        border-color: rgb(7 110 87 / 0.45);
        background: #F7FBF9;
        box-shadow: 0 2px 8px rgb(4 37 48 / 0.07);
    }
    .kpa-am__artifact-btn:hover .kpa-am__artifact-icon,
    .kpa-am__artifact-btn:hover .kpa-am__chevron {
        color: #076E57;
    }
    .kpa-am.is-open .kpa-am__artifact-btn {
        border-color: #076E57;
        background: #F7FBF9;
        box-shadow: 0 2px 10px rgb(7 110 87 / 0.12);
    }
    .kpa-am.is-open .kpa-am__artifact-btn .kpa-am__chevron {
        color: #076E57;
    }
    @media (max-width: 1100px) {
        .kpa-am__artifact-btn {
            max-width: min(9.5rem, 28vw);
            padding: 0.32rem 0.5rem;
            font-size: 0.75rem;
            gap: 0.35rem;
        }
    }
    .kpa-am__trigger, .kpa-am__mtrigger {
        display: inline-flex; align-items: center; gap: 8px;
        border: 1px solid var(--kpa-border, #E6EBE7); background: #fff;
        border-radius: 10px; padding: 6px 12px 6px 8px; cursor: pointer;
        font-family: inherit; font-size: 12.5px; color: var(--kpa-text, #13141C);
        transition: border-color .15s ease, background .15s ease;
    }
    .kpa-am__trigger:hover, .kpa-am__mtrigger:hover { border-color: var(--kpa-green, #076E57); background: var(--kpa-bg, #F7FBF9); }
    .kpa-am__avatar, .kpa-am__avatar--lg {
        display: grid; place-items: center; width: 30px; height: 30px; flex: 0 0 30px;
        border-radius: 9px; background: #DCE9E3; color: #042530; font-weight: 800; font-size: 12px; overflow: hidden;
    }
    .kpa-am__avatar--lg { width: 40px; height: 40px; flex-basis: 40px; font-size: 15px; }
    .kpa-am__avatar--guest { background: var(--kpa-green-soft, #E8F0EC); color: #076E57; }
    .kpa-am__avatar img { width: 100%; height: 100%; object-fit: cover; }
    .kpa-am__name { font-weight: 700; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .kpa-am__chevron { font-size: 9px; color: #758078; transition: transform .2s ease; }
    .kpa-am.is-open .kpa-am__chevron { transform: rotate(180deg); }

    /* پنل — fixed + portal به body تا زیر overflow/transform هدر نرود */
    .kpa-am__panel {
        position: fixed;
        top: 0;
        left: 0;
        width: min(290px, calc(100% - 20px));
        max-width: min(290px, calc(100dvw - 20px));
        background: #fff;
        border: 1px solid var(--kpa-border, #E6EBE7);
        border-radius: 14px;
        box-shadow: 0 14px 40px rgba(4, 37, 48, .14);
        z-index: 220;
        overflow: hidden;
        opacity: 0;
        transform: translateY(-6px);
        transition: opacity .18s ease, transform .18s ease;
        pointer-events: none;
    }
    /* is-open روی خود پنل لازم است چون بعد از portal دیگر فرزند .kpa-am نیست */
    .kpa-am.is-open .kpa-am__panel,
    .kpa-am__panel.is-open {
        opacity: 1;
        transform: translateY(0);
        pointer-events: auto;
    }
    .kpa-am__panel[hidden] { display: none !important; }

    .kpa-am__head { display: flex; align-items: center; gap: 11px; padding: 14px 16px; border-bottom: 1px solid var(--kpa-border, #E6EBE7); background: var(--kpa-bg, #F7FBF9); }
    .kpa-am__meta { line-height: 1.5; min-width: 0; }
    .kpa-am__meta b { display: block; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .kpa-am__meta small { display: block; font-size: 10.5px; color: #758078; direction: ltr; text-align: right; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .kpa-am__stats { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 12px 14px 4px; }
    .kpa-am__stat {
        display: flex; flex-direction: column; align-items: center; gap: 3px;
        background: var(--kpa-bg, #F7FBF9); border: 1px solid var(--kpa-border, #E6EBE7);
        border-radius: 10px; padding: 9px 6px; text-decoration: none; transition: border-color .15s ease;
    }
    .kpa-am__stat:hover { border-color: var(--kpa-gold, #93B029); }
    .kpa-am__stat i { font-size: 13px; color: #93B029; }
    .kpa-am__stat-num { font-size: 15px; font-weight: 800; color: #042530; }
    .kpa-am__stat-label { font-size: 9.5px; color: #758078; }

    .kpa-am__links { padding: 10px 8px 8px; max-height: 320px; overflow-y: auto; }
    .kpa-am__link {
        display: flex; align-items: center; gap: 10px; padding: 9px 11px; border-radius: 9px;
        font-size: 12.5px; font-weight: 600; color: #13141C; text-decoration: none; transition: background .13s ease;
    }
    .kpa-am__link i { width: 18px; text-align: center; font-size: 12.5px; color: #8A968F; }
    .kpa-am__link:hover { background: var(--kpa-bg, #F7FBF9); color: #076E57; }
    .kpa-am__link:hover i { color: #076E57; }
    .kpa-am__badge { margin-right: auto; background: #B84B42; color: #fff; font-size: 9.5px; font-weight: 700; border-radius: 99px; padding: 1px 7px; }

    .kpa-am__admin { border-top: 1px solid var(--kpa-border, #E6EBE7); padding: 8px; }
    .kpa-am__admin-label { font-size: 9.5px; font-weight: 700; color: #92701F; padding: 2px 10px 6px; letter-spacing: .03em; }
    .kpa-am__link--admin { background: #F6F0E0; color: #92701F; }
    .kpa-am__link--admin i { color: #92701F; }
    .kpa-am__link--admin:hover { background: #EFE3C4; color: #042530; }

    .kpa-am__foot { border-top: 1px solid var(--kpa-border, #E6EBE7); padding: 8px; }
    .kpa-am__logout {
        display: flex; align-items: center; gap: 10px; width: 100%;
        padding: 9px 11px; border-radius: 9px; border: none; background: none; cursor: pointer;
        font-family: inherit; font-size: 12.5px; font-weight: 700; color: #B84B42; transition: background .13s ease;
    }
    .kpa-am__logout i { width: 18px; text-align: center; font-size: 12.5px; }
    .kpa-am__logout:hover { background: #FAE9E7; }

    /* موبایل — آکاردئون */
    .kpa-am--mobile .kpa-am__mtrigger {
        display: flex; width: 100%; justify-content: space-between;
        border: 1px solid var(--kpa-border, #E6EBE7); border-radius: 10px; padding: 10px 12px;
    }
    .kpa-am--mobile .kpa-am__mtrigger .kpa-am__meta b { font-size: 12.5px; }
    .kpa-am--mobile .kpa-am__mpanel { position: static; width: 100%; box-shadow: none; opacity: 1; transform: none; margin-top: 8px; }
    .kpa-am--mobile .kpa-am__stats { grid-template-columns: 1fr 1fr; }

    @media (max-width: 767px) {
        .kpa-am:not(.kpa-am--mobile) .kpa-am__panel {
            width: auto;
            max-width: none;
        }
    }
</style>

<script>
    (function () {
        var root = document.querySelector('.{{ $uid }}');
        if (!root) return;

        var toggles = root.querySelectorAll('[data-am-toggle]');
        var panel = root.querySelector('[data-am-panel]');
        var isMobileVariant = root.classList.contains('kpa-am--mobile');

        function placePanel() {
            if (!panel || isMobileVariant || panel.hidden) return;
            var trigger = toggles[0];
            if (!trigger) return;

            var rect = trigger.getBoundingClientRect();
            var gap = 8;
            var width = Math.min(290, window.innerWidth - 20);
            // تراز با لبه راست تریگر (مناسب RTL و منوی سمت چپ هدر)
            var left = rect.right - width;

            if (left + width > window.innerWidth - 10) {
                left = Math.max(10, window.innerWidth - width - 10);
            }
            if (left < 10) left = 10;

            var header = document.getElementById('kpaHeader');
            var headerBottom = header ? header.getBoundingClientRect().bottom : 0;
            // همیشه زیر کل هدر sticky باز شود تا با نوار سبز هم‌پوشانی نداشته باشد
            var top = Math.max(rect.bottom + gap, headerBottom + gap);
            var estimatedHeight = Math.min(panel.scrollHeight || panel.offsetHeight || 360, window.innerHeight - 24);
            if (top + estimatedHeight > window.innerHeight - 10) {
                top = Math.max(10, window.innerHeight - estimatedHeight - 10);
            }

            panel.style.top = top + 'px';
            panel.style.left = left + 'px';
            panel.style.right = 'auto';
            panel.style.width = width + 'px';
        }

        function mountPanelToBody() {
            if (!panel || isMobileVariant) return;
            // transform روی هدر، fixed را به containing block تبدیل می‌کند و overflow می‌برد
            if (panel.parentElement !== document.body) {
                document.body.appendChild(panel);
            }
        }

        function restorePanel() {
            if (!panel || isMobileVariant) return;
            if (panel.parentElement !== root) {
                root.appendChild(panel);
            }
            panel.classList.remove('is-open');
            panel.style.top = '';
            panel.style.left = '';
            panel.style.right = '';
            panel.style.width = '';
        }

        function closeForeignPanels() {
            document.querySelectorAll('.kpa-am.is-open').forEach(function (other) {
                if (other === root) return;
                other.classList.remove('is-open');
                other.querySelectorAll('[data-am-toggle]').forEach(function (btn) {
                    btn.setAttribute('aria-expanded', 'false');
                });
            });
            document.querySelectorAll('[data-am-panel].is-open, [data-am-panel]:not([hidden])').forEach(function (op) {
                if (op === panel) return;
                op.classList.remove('is-open');
                op.hidden = true;
                op.style.top = '';
                op.style.left = '';
                op.style.right = '';
                op.style.width = '';
                var ownerClass = op.getAttribute('data-am-owner');
                var owner = ownerClass ? document.querySelector('.' + CSS.escape(ownerClass)) : null;
                if (owner && op.parentElement !== owner) owner.appendChild(op);
            });
        }

        function openPanel() {
            closeForeignPanels();
            root.classList.add('is-open');
            if (panel) {
                mountPanelToBody();
                panel.hidden = false;
                panel.classList.add('is-open');
                placePanel();
                requestAnimationFrame(placePanel);
            }
            toggles.forEach(function (t) { t.setAttribute('aria-expanded', 'true'); });
        }
        function closePanel() {
            root.classList.remove('is-open');
            if (panel) {
                panel.classList.remove('is-open');
                panel.hidden = true;
                restorePanel();
            }
            toggles.forEach(function (t) { t.setAttribute('aria-expanded', 'false'); });
        }

        toggles.forEach(function (t) {
            t.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (root.classList.contains('is-open')) closePanel();
                else openPanel();
            });
        });

        document.addEventListener('click', function (e) {
            if (!root.classList.contains('is-open')) return;
            var inTrigger = root.contains(e.target);
            var inPanel = panel && panel.contains(e.target);
            if (!inTrigger && !inPanel) closePanel();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && root.classList.contains('is-open')) {
                closePanel();
            }
        });

        window.addEventListener('resize', function () {
            if (root.classList.contains('is-open')) placePanel();
        });

        window.addEventListener('scroll', function () {
            if (root.classList.contains('is-open')) placePanel();
        }, true);

        root.querySelectorAll('[data-am-close]').forEach(function (link) {
            link.addEventListener('click', function () { closePanel(); });
        });
    })();
</script>
