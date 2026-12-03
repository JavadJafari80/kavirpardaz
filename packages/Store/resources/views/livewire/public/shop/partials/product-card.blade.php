@php
    $img = $product->primaryImage?->path;
    $onSale = $product->saleIsActive();
    $price = $product->effectiveUnitPrice();
@endphp
<article class="kps-card">
    <a href="{{ route('shop.product', $product->slug) }}" class="kps-card__media" aria-label="{{ $product->name }}">
        @if($onSale)
            <span class="kps-badge"><i class="fas fa-tag"></i> فروش ویژه</span>
        @endif
        @if($img)
            <img src="{{ asset('storage/'.$img) }}" alt="{{ $product->name }}" loading="lazy">
        @else
            <span class="kps-card__placeholder" aria-hidden="true"><i class="fas fa-microchip"></i></span>
        @endif
    </a>
    <div class="kps-card__body">
        @if($product->brand)
            <div class="kps-card__brand">{{ $product->brand->name }}</div>
        @endif
        <h2><a href="{{ route('shop.product', $product->slug) }}">{{ $product->name }}</a></h2>
        <div class="kps-price">
            @if($onSale)<span class="old">{{ number_format((float) $product->regular_price) }}</span>@endif
            <span class="now">{{ number_format((float) $price) }} تومان</span>
        </div>
        <div class="kps-card__actions">
            <button type="button" class="kpa-btn kpa-btn--primary kpa-btn--sm" wire:click="addToCart({{ $product->id }})">
                <i class="fas fa-cart-plus"></i>
                <span class="kps-card__cta-label">افزودن به سبد</span>
            </button>
        </div>
    </div>
</article>
