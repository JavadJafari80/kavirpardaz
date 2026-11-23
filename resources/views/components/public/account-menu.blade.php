@php
    use App\Helpers\FormatHelper;
    use App\Models\Consultation\ConsultationReservation;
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

@if ($variant === 'desktop')
    <div class="kpa-am {{ $uid }}" data-variant="desktop">
        @if($user)
            <button type="button" class="kpa-am__trigger" aria-expanded="false" aria-haspopup="true" data-am-toggle>
                <span class="kpa-am__avatar">{{ FormatHelper::initialLetter($user->name) }}</span>
                <span class="kpa-am__name">{{ \Illuminate\Support\Str::limit($user->name, 14) }}</span>
                <i class="fas fa-chevron-down kpa-am__chevron"></i>
            </button>

            <div class="kpa-am__panel" data-am-panel hidden>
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
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="kpa-am__logout">
                            <i class="fas fa-arrow-right-from-bracket"></i>
                            <span>خروج از حساب</span>
                        </button>
                    </form>
                </div>
            </div>
        @else
            <button type="button" class="kpa-am__trigger" aria-expanded="false" aria-haspopup="true" data-am-toggle>
                <span class="kpa-am__avatar kpa-am__avatar--guest"><i class="fas fa-user"></i></span>
                <span class="kpa-am__name">حساب کاربری</span>
                <i class="fas fa-chevron-down kpa-am__chevron"></i>
            </button>
            <div class="kpa-am__panel" data-am-panel hidden>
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
                    <form method="POST" action="{{ route('logout') }}">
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
    .kpa-am__trigger, .kpa-am__mtrigger {
        display: inline-flex; align-items: center; gap: 8px;
        border: 1px solid var(--kpa-border, #E6EBE7); background: #fff;
        border-radius: 10px; padding: 6px 12px 6px 8px; cursor: pointer;
        font-family: inherit; font-size: 12.5px; color: var(--kpa-text, #202923);
        transition: border-color .15s ease, background .15s ease;
    }
    .kpa-am__trigger:hover, .kpa-am__mtrigger:hover { border-color: var(--kpa-green, #1D5948); background: var(--kpa-bg, #F7F8F5); }
    .kpa-am__avatar, .kpa-am__avatar--lg {
        display: grid; place-items: center; width: 30px; height: 30px; flex: 0 0 30px;
        border-radius: 9px; background: #DCE9E3; color: #123D32; font-weight: 800; font-size: 12px; overflow: hidden;
    }
    .kpa-am__avatar--lg { width: 40px; height: 40px; flex-basis: 40px; font-size: 15px; }
    .kpa-am__avatar--guest { background: var(--kpa-green-soft, #E8F0EC); color: #1D5948; }
    .kpa-am__avatar img { width: 100%; height: 100%; object-fit: cover; }
    .kpa-am__name { font-weight: 700; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .kpa-am__chevron { font-size: 9px; color: #758078; transition: transform .2s ease; }
    .kpa-am.is-open .kpa-am__chevron { transform: rotate(180deg); }

    /* پنل */
    .kpa-am__panel {
        position: absolute; top: calc(100% + 10px); inset-inline-end: 0;
        width: 290px; background: #fff; border: 1px solid var(--kpa-border, #E6EBE7);
        border-radius: 14px; box-shadow: 0 14px 40px rgba(18, 61, 50, .14);
        z-index: 80; overflow: hidden;
        opacity: 0; transform: translateY(-6px); transition: opacity .18s ease, transform .18s ease;
    }
    .kpa-am.is-open .kpa-am__panel { opacity: 1; transform: translateY(0); }
    .kpa-am__panel[hidden] { display: none; }

    .kpa-am__head { display: flex; align-items: center; gap: 11px; padding: 14px 16px; border-bottom: 1px solid var(--kpa-border, #E6EBE7); background: var(--kpa-bg, #F7F8F5); }
    .kpa-am__meta { line-height: 1.5; min-width: 0; }
    .kpa-am__meta b { display: block; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .kpa-am__meta small { display: block; font-size: 10.5px; color: #758078; direction: ltr; text-align: right; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .kpa-am__stats { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 12px 14px 4px; }
    .kpa-am__stat {
        display: flex; flex-direction: column; align-items: center; gap: 3px;
        background: var(--kpa-bg, #F7F8F5); border: 1px solid var(--kpa-border, #E6EBE7);
        border-radius: 10px; padding: 9px 6px; text-decoration: none; transition: border-color .15s ease;
    }
    .kpa-am__stat:hover { border-color: var(--kpa-gold, #C8A24A); }
    .kpa-am__stat i { font-size: 13px; color: #C8A24A; }
    .kpa-am__stat-num { font-size: 15px; font-weight: 800; color: #123D32; }
    .kpa-am__stat-label { font-size: 9.5px; color: #758078; }

    .kpa-am__links { padding: 10px 8px 8px; max-height: 320px; overflow-y: auto; }
    .kpa-am__link {
        display: flex; align-items: center; gap: 10px; padding: 9px 11px; border-radius: 9px;
        font-size: 12.5px; font-weight: 600; color: #202923; text-decoration: none; transition: background .13s ease;
    }
    .kpa-am__link i { width: 18px; text-align: center; font-size: 12.5px; color: #8A968F; }
    .kpa-am__link:hover { background: var(--kpa-bg, #F7F8F5); color: #1D5948; }
    .kpa-am__link:hover i { color: #1D5948; }
    .kpa-am__badge { margin-right: auto; background: #B84B42; color: #fff; font-size: 9.5px; font-weight: 700; border-radius: 99px; padding: 1px 7px; }

    .kpa-am__admin { border-top: 1px solid var(--kpa-border, #E6EBE7); padding: 8px; }
    .kpa-am__admin-label { font-size: 9.5px; font-weight: 700; color: #92701F; padding: 2px 10px 6px; letter-spacing: .03em; }
    .kpa-am__link--admin { background: #F6F0E0; color: #92701F; }
    .kpa-am__link--admin i { color: #92701F; }
    .kpa-am__link--admin:hover { background: #EFE3C4; color: #123D32; }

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
            position: fixed; top: 64px; inset-inline-start: 10px; inset-inline-end: 10px; width: auto;
        }
    }
</style>

<script>
    (function () {
        var root = document.querySelector('.{{ $uid }}');
        if (!root) return;

        var toggles = root.querySelectorAll('[data-am-toggle]');
        var panel = root.querySelector('[data-am-panel]');

        function openPanel() {
            root.classList.add('is-open');
            if (panel) { panel.hidden = false; }
            toggles.forEach(function (t) { t.setAttribute('aria-expanded', 'true'); });
        }
        function closePanel() {
            root.classList.remove('is-open');
            if (panel) { panel.hidden = true; }
            toggles.forEach(function (t) { t.setAttribute('aria-expanded', 'false'); });
        }

        toggles.forEach(function (t) {
            t.addEventListener('click', function (e) {
                e.stopPropagation();
                var isOpen = root.classList.contains('is-open');
                // بستن بقیه منوهای باز در صفحه
                document.querySelectorAll('.kpa-am.is-open').forEach(function (other) {
                    if (other !== root) {
                        other.classList.remove('is-open');
                        var op = other.querySelector('[data-am-panel]');
                        if (op) op.hidden = true;
                    }
                });
                if (isOpen) closePanel(); else openPanel();
            });
        });

        // بستن با کلیک بیرون
        document.addEventListener('click', function (e) {
            if (root.classList.contains('is-open') && !root.contains(e.target)) {
                closePanel();
            }
        });

        // بستن با Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && root.classList.contains('is-open')) {
                closePanel();
            }
        });

        // بستن بعد از کلیک لینک
        root.querySelectorAll('[data-am-close]').forEach(function (link) {
            link.addEventListener('click', function () { closePanel(); });
        });
    })();
</script>
