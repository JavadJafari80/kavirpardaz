@php
    $current = $current ?? '';
@endphp
<div class="kps-toolbar">
    <div class="kps-toolbar__links">
        <a href="{{ route('shop.index') }}" class="kps-chip-link {{ $current === 'shop' ? 'is-active' : '' }}">
            <i class="fas fa-microchip"></i> سخت‌افزار
        </a>
        <a href="{{ route('shop.cart') }}" class="kps-chip-link {{ $current === 'cart' ? 'is-active' : '' }}">
            <i class="fas fa-shopping-basket"></i> سبد خرید
        </a>
        <a href="{{ route('shop.compare') }}" class="kps-chip-link {{ $current === 'compare' ? 'is-active' : '' }}">
            <i class="fas fa-balance-scale"></i> مقایسه
        </a>
        @auth
            <a href="{{ route('account.wishlist') }}" class="kps-chip-link {{ $current === 'wishlist' ? 'is-active' : '' }}">
                <i class="far fa-heart"></i> علاقه‌مندی
            </a>
            <a href="{{ route('account.store-orders') }}" class="kps-chip-link {{ $current === 'orders' ? 'is-active' : '' }}">
                <i class="fas fa-receipt"></i> سفارش‌ها
            </a>
        @endauth
    </div>
</div>
