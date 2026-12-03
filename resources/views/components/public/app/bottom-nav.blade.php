@php
    $cartCount = 0;
    try {
        $cart = app(\Packages\Store\Services\StoreCartService::class)->resolveCart(request(), auth()->user());
        $cart->loadMissing('items');
        $cartCount = (int) $cart->items->sum('quantity');
    } catch (\Throwable $e) {
        $cartCount = 0;
    }

    $tabs = [
        [
            'label' => 'فروشگاه',
            'icon' => 'fas fa-house',
            'url' => route('home'),
            'active' => request()->routeIs('home'),
        ],
        [
            'label' => 'دسته‌بندی',
            'icon' => 'fas fa-th-large',
            'url' => route('browse'),
            'active' => request()->routeIs('browse'),
        ],
        [
            'label' => 'تخفیف‌ها',
            'icon' => 'fas fa-percent',
            'url' => route('shop.index'),
            'active' => (request()->routeIs('shop.*') && ! request()->routeIs('shop.cart') && ! request()->routeIs('shop.checkout') && ! request()->routeIs('shop.payment*'))
                || request()->routeIs('products.price')
                || request()->routeIs('pricing')
                || request()->routeIs('pricing.*'),
        ],
        [
            'label' => 'سبد خرید',
            'icon' => 'fas fa-shopping-bag',
            'url' => route('shop.cart'),
            'active' => request()->routeIs('shop.cart') || request()->routeIs('shop.checkout') || request()->routeIs('shop.payment*'),
            'badge' => $cartCount,
        ],
        [
            'label' => 'حساب من',
            'icon' => 'fas fa-user',
            'url' => auth()->check() ? route('account.dashboard') : route('login'),
            'active' => request()->routeIs('account.*') || request()->routeIs('login') || request()->routeIs('register'),
        ],
    ];
@endphp

<nav class="kpa-app-tabs" aria-label="ناوبری اپلیکیشن">
    <div class="kpa-app-tabs__row">
        @foreach ($tabs as $tab)
            <a href="{{ $tab['url'] }}"
               class="kpa-app-tabs__item {{ ! empty($tab['active']) ? 'is-active' : '' }}"
               @if (! empty($tab['active'])) aria-current="page" @endif>
                <span class="kpa-app-tabs__icon-wrap">
                    <i class="{{ $tab['icon'] }}" aria-hidden="true"></i>
                    @if (! empty($tab['badge']) && $tab['badge'] > 0)
                        <span class="kpa-app-tabs__badge">{{ $tab['badge'] > 9 ? '۹+' : \App\Helpers\FormatHelper::faNum($tab['badge']) }}</span>
                    @endif
                </span>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
