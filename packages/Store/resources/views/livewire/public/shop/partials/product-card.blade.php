@php
    $img = $product->primaryImage?->path;
    $onSale = $product->saleIsActive();
    $price = $product->effectiveUnitPrice();
    $needsInquiry = $product->requiresPriceInquiry();
    $disc = $onSale ? $product->discountPercent() : null;
@endphp
<article class="kps-card">
    <a href="{{ route('shop.product', $product->slug) }}" class="kps-card__link" aria-label="{{ $product->name }}">
        <div class="kps-card__media">
            @if ($onSale && $disc)
                <span class="kps-card__tag">فروش ویژه</span>
            @elseif ($needsInquiry)
                <span class="kps-card__tag kps-card__tag--soft">استعلام قیمت</span>
            @endif
            @if ($img)
                <img src="{{ asset('storage/'.$img) }}" alt="{{ $product->name }}" loading="lazy" width="320" height="320">
            @else
                <span class="kps-card__placeholder" aria-hidden="true"><i class="fas fa-microchip"></i></span>
            @endif
        </div>

        <div class="kps-card__body">
            <h2 class="kps-card__title">{{ $product->name }}</h2>

            <div class="kps-card__price-row">
                <div class="kps-card__price-main">
                    @if ($needsInquiry)
                        <div class="kps-card__inquiry">استعلام قیمت</div>
                    @else
                        @if ($onSale)
                            <div class="kps-card__old">{{ number_format((float) $product->regular_price) }}</div>
                        @endif
                        <div class="kps-card__now">
                            <span class="kps-card__amount">{{ number_format((float) $price) }}</span>
                            <small>تومان</small>
                        </div>
                    @endif
                </div>
                @if ($disc)
                    <span class="kps-card__disc" aria-label="{{ $disc }} درصد تخفیف">٪{{ $disc }}</span>
                @endif
            </div>
        </div>
    </a>
</article>
