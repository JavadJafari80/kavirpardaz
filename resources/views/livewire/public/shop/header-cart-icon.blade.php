@php
    use App\Helpers\FormatHelper;
    $countLabel = FormatHelper::faNum($count);
@endphp

<div @class([
    'kpa-header-cart',
    'kpa-header-cart--menu' => $variant === 'menu',
    'kpa-header-cart--nav' => $variant === 'nav',
])>
    @if ($variant === 'menu')
        <a href="{{ route('shop.cart') }}" class="kpa-btn kpa-btn--outline kpa-btn--sm kpa-btn--block kpa-header-cart-menu">
            <span class="kpa-header-cart-menu__label">
                <i class="fas fa-shopping-bag"></i>
                سبد خرید سخت‌افزار
            </span>
            @if ($count > 0)
                <span class="kpa-header-cart-menu__count" aria-label="{{ $countLabel }} کالا در سبد">{{ $countLabel }}</span>
            @endif
        </a>
    @elseif ($variant === 'nav')
        <a
            href="{{ route('shop.cart') }}"
            class="kpa-cart-artifact"
            aria-label="سبد خرید{{ $count > 0 ? ' — '.$countLabel.' کالا' : '' }}"
            title="سبد خرید"
        >
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="9" cy="19" r="1.5"/>
                <circle cx="17" cy="19" r="1.5"/>
                <path d="M3 5h2l2.4 10.2a1.5 1.5 0 0 0 1.5 1.3h8.2a1.5 1.5 0 0 0 1.4 -1.1l1.5 -6.4h-13.5"/>
            </svg>
            <span class="kpa-cart-artifact__badge" aria-hidden="true">{{ $countLabel }}</span>
        </a>
    @else
        <a
            href="{{ route('shop.cart') }}"
            class="kpa-icon-btn kpa-icon-btn--cart"
            aria-label="سبد خرید سخت‌افزار{{ $count > 0 ? ' — '.$countLabel.' کالا' : '' }}"
            title="سبد خرید سخت‌افزار"
        >
            <i class="fas fa-shopping-bag" aria-hidden="true"></i>
            <span class="kpa-cart-badge" aria-hidden="true">{{ $countLabel }}</span>
        </a>
    @endif
</div>
