@props(['product'])

@php
    $image = optional($product->images->sortByDesc(fn ($i) => $i->is_primary)->first());
    $imageUrl = $image ? $image->getUrl() : null;
    $price = $product->currentPrice?->amount ?? $product->base_price;
    // Product pages redirect straight to the price calculator when the
    // product has an active pricing plan.
    $calculatorUrl = $product->activePricingPlan
        ? route('products.price', ['slug' => $product->slug])
        : null;
@endphp

<article {{ $attributes->merge(['class' => 'kpa-product-card']) }}>
    <a href="{{ $calculatorUrl ?? '#main-content' }}" class="kpa-product-card-media" tabindex="-1" aria-hidden="true">
        @if($imageUrl)
            <img src="{{ $imageUrl }}" alt="{{ $product->name }}" loading="lazy">
        @else
            <span class="media-fallback"><i class="fas fa-box"></i></span>
        @endif
    </a>
    <div class="kpa-product-card-body">
        @if($product->category)
            <span class="kpa-badge kpa-badge--gold">{{ $product->category->name }}</span>
        @endif
        <h3>
            @if($calculatorUrl)
                <a href="{{ $calculatorUrl }}">{{ $product->name }}</a>
            @else
                {{ $product->name }}
            @endif
        </h3>
        <p>{{ $product->short_description ?? $product->menu_title ?? 'برای مشاهده قیمت از منوی محصولات استفاده کنید.' }}</p>
        <div class="kpa-product-card-foot">
            <span class="kpa-price">{{ number_format((float) $price, 0) }}<small>تومان</small></span>
            @if($calculatorUrl)
                <a href="{{ $calculatorUrl }}" class="kpa-btn kpa-btn--soft kpa-btn--sm">
                    محاسبه قیمت <i class="fas fa-arrow-left text-[0.62rem]"></i>
                </a>
            @endif
        </div>
    </div>
</article>
