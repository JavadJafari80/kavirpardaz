@props([
    'unreadNotifications' => 0,
])

@php
    use App\Helpers\FormatHelper;

    $user = auth()->user();
    $isAdmin = $user && method_exists($user, 'isAdmin') && $user->isAdmin();

    $groups = [
        [
            'id' => 'orders',
            'label' => 'سفارش و خرید',
            'icon' => 'fas fa-bag-shopping',
            'match' => ['account.orders*', 'account.store-orders', 'account.wishlist'],
            'items' => [
                ['route' => 'account.orders', 'match' => 'account.orders*', 'icon' => 'fas fa-cart-shopping', 'label' => 'سفارش‌های من'],
                ['route' => 'account.store-orders', 'match' => 'account.store-orders', 'icon' => 'fas fa-microchip', 'label' => 'سفارش‌های فروشگاه'],
                ['route' => 'account.wishlist', 'match' => 'account.wishlist', 'icon' => 'far fa-heart', 'label' => 'علاقه‌مندی فروشگاه'],
            ],
        ],
        [
            'id' => 'consultation',
            'label' => 'مشاوره',
            'icon' => 'far fa-calendar-check',
            'match' => ['account.consultations*', 'consultation.booking'],
            'items' => [
                ['route' => 'account.consultations', 'match' => 'account.consultations*', 'icon' => 'far fa-calendar-check', 'label' => 'جلسات مشاوره من'],
                ['route' => 'consultation.booking', 'match' => 'consultation.booking', 'icon' => 'far fa-calendar-plus', 'label' => 'رزرو جلسه مشاوره'],
            ],
        ],
        ...(\Illuminate\Support\Facades\Route::has('education.account') ? [[
            'id' => 'learning',
            'label' => 'آموزش‌های من',
            'icon' => 'fas fa-graduation-cap',
            'match' => ['education.account*'],
            'items' => [
                ['route' => 'education.account', 'match' => 'education.account', 'icon' => 'fas fa-graduation-cap', 'label' => 'آموزش‌های من'],
                ['route' => 'education.account.courses', 'match' => 'education.account.courses', 'icon' => 'fas fa-book', 'label' => 'دوره‌های من'],
                ['route' => 'education.account.videos', 'match' => 'education.account.videos', 'icon' => 'fas fa-play', 'label' => 'ویدئوهای من'],
                ['route' => 'education.account.progress', 'match' => 'education.account.progress', 'icon' => 'fas fa-clock-rotate-left', 'label' => 'ادامه تماشا'],
            ],
        ]] : []),
        [
            'id' => 'finance',
            'label' => 'مالی',
            'icon' => 'fas fa-wallet',
            'match' => ['account.payments', 'account.wallet*', 'account.invoices*', 'account.nfc*'],
            'items' => [
                ['route' => 'account.payments', 'match' => 'account.payments', 'icon' => 'fas fa-credit-card', 'label' => 'پرداخت‌ها و تراکنش‌ها'],
                ...(\Illuminate\Support\Facades\Route::has('account.nfc') ? [['route' => 'account.nfc', 'match' => 'account.nfc*', 'icon' => 'fas fa-id-card', 'label' => 'کارت هوشمند من']] : []),
                ['route' => 'account.wallet', 'match' => 'account.wallet*', 'icon' => 'fas fa-wallet', 'label' => 'کیف پول من'],
                ['route' => 'account.invoices', 'match' => 'account.invoices*', 'icon' => 'far fa-file-lines', 'label' => 'پیش‌فاکتورها'],
            ],
        ],
        [
            'id' => 'account',
            'label' => 'حساب و پشتیبانی',
            'icon' => 'far fa-user',
            'match' => ['account.notifications', 'account.profile', 'account.support'],
            'items' => [
                [
                    'route' => 'account.notifications',
                    'match' => 'account.notifications',
                    'icon' => 'far fa-bell',
                    'label' => 'اعلان‌ها',
                    'badge' => $unreadNotifications,
                ],
                ['route' => 'account.profile', 'match' => 'account.profile', 'icon' => 'far fa-id-badge', 'label' => 'اطلاعات حساب'],
                ['route' => 'account.support', 'match' => 'account.support', 'icon' => 'far fa-circle-question', 'label' => 'پشتیبانی و درخواست‌ها'],
            ],
        ],
        [
            'id' => 'explore',
            'label' => 'دسترسی سریع',
            'icon' => 'fas fa-compass',
            'match' => ['shop.*', 'home'],
            'items' => [
                ['route' => 'shop.index', 'match' => 'shop.*', 'icon' => 'fas fa-microchip', 'label' => 'فروشگاه'],
                ['route' => 'home', 'match' => 'home', 'icon' => 'fas fa-laptop-code', 'label' => 'مشاهده نرم‌افزارها'],
            ],
        ],
    ];

    if ($isAdmin) {
        $groups[] = [
            'id' => 'admin',
            'label' => 'مدیریت',
            'icon' => 'fas fa-gauge-high',
            'match' => ['admin.*'],
            'items' => [
                ['route' => 'admin.dashboard', 'match' => 'admin.*', 'icon' => 'fas fa-gauge-high', 'label' => 'ورود به پنل مدیریت'],
            ],
        ];
    }

    $openMap = [];
    foreach ($groups as $group) {
        $isOpen = false;
        foreach ($group['match'] as $pattern) {
            if (request()->routeIs($pattern)) {
                $isOpen = true;
                break;
            }
        }
        $openMap[$group['id']] = $isOpen;
    }
@endphp

<nav
    class="acc-nav"
    aria-label="منوی پنل کاربری"
    x-data="{ open: @js($openMap) }"
>
    <a
        href="{{ route('account.dashboard') }}"
        class="acc-nav__link {{ request()->routeIs('account.dashboard') ? 'is-active' : '' }}"
        @click="$dispatch('acc-nav-close')"
    >
        <i class="fas fa-house" aria-hidden="true"></i>
        <span>داشبورد</span>
    </a>

    @foreach ($groups as $group)
        @php
            $groupActive = false;
            foreach ($group['match'] as $pattern) {
                if (request()->routeIs($pattern)) {
                    $groupActive = true;
                    break;
                }
            }
        @endphp

        <div class="acc-nav__group {{ $groupActive ? 'is-current' : '' }}" data-group="{{ $group['id'] }}">
            <button
                type="button"
                class="acc-nav__group-btn"
                :aria-expanded="open['{{ $group['id'] }}'] ? 'true' : 'false'"
                @click="open['{{ $group['id'] }}'] = !open['{{ $group['id'] }}']"
            >
                <i class="{{ $group['icon'] }}" aria-hidden="true"></i>
                <span>{{ $group['label'] }}</span>
                <i class="fas fa-chevron-down acc-nav__chevron" :class="open['{{ $group['id'] }}'] && 'is-open'" aria-hidden="true"></i>
            </button>

            <div
                class="acc-nav__group-body"
                x-show="open['{{ $group['id'] }}']"
                x-cloak
            >
                @foreach ($group['items'] as $item)
                    @php
                        $itemActive = request()->routeIs($item['match']);
                        $badge = (int) ($item['badge'] ?? 0);
                    @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        class="acc-nav__link acc-nav__link--child {{ $itemActive ? 'is-active' : '' }}"
                        @click="$dispatch('acc-nav-close')"
                        @if($itemActive) aria-current="page" @endif
                    >
                        <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                        @if ($badge > 0)
                            <span class="badge-dot">{{ FormatHelper::faNum(min($badge, 9)) }}{{ $badge > 9 ? '+' : '' }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach

    <div class="acc-nav__foot">
        <form id="acc-logout-form" data-kp-logout action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="acc-nav__link acc-nav__link--logout">
                <i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i>
                <span>خروج از حساب</span>
            </button>
        </form>
    </div>
</nav>
