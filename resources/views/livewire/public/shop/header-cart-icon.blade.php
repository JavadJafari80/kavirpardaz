@php
    use App\Helpers\FormatHelper;
    $countLabel = FormatHelper::faNum($count);
@endphp

<div @class([
    'kpa-header-cart',
    'kpa-header-cart--menu' => $variant === 'menu',
])>
    @if ($variant === 'menu')
        <a href="{{ route('shop.cart') }}" class="kpa-btn kpa-btn--outline kpa-btn--sm kpa-btn--block kpa-header-cart-menu">
            <span class="kpa-header-cart-menu__label">
                <i class="fas fa-shopping-basket"></i>
                سبد خرید سخت‌افزار
            </span>
            @if ($count > 0)
                <span class="kpa-header-cart-menu__count" aria-label="{{ $countLabel }} کالا در سبد">{{ $countLabel }}</span>
            @endif
        </a>
    @else
        <a
            href="{{ route('shop.cart') }}"
            class="kpa-icon-btn kpa-icon-btn--cart"
            aria-label="سبد خرید سخت‌افزار{{ $count > 0 ? ' — '.$countLabel.' کالا' : '' }}"
            title="سبد خرید سخت‌افزار"
        >
            <i class="fas fa-shopping-basket"></i>
            @if ($count > 0)
                <span class="kpa-cart-badge" aria-hidden="true">{{ $countLabel }}</span>
            @endif
        </a>
    @endif
</div>
