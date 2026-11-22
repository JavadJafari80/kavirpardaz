@php
    $img = $product->primaryImage?->path ?? $product->images->first()?->path;
    $onSale = $product->saleIsActive();
    $price = $product->effectiveUnitPrice();
@endphp
@include('livewire.public.shop.partials.shop-assets')

<div class="kpa-container kps-page">
    <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('home') }}">خانه</a>
        <span class="sep">/</span>
        <a href="{{ route('shop.index') }}">سخت‌افزار</a>
        @if ($product->brand)
            <span class="sep">/</span>
            <a href="{{ route('shop.brand', $product->brand->slug) }}">{{ $product->brand->name }}</a>
        @endif
        <span class="sep">/</span>
        <span class="current">{{ $product->name }}</span>
    </nav>

    @include('livewire.public.shop.partials.shop-toolbar', ['current' => 'shop'])

    @if (session('success'))
        <div class="kps-flash ok"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif

    <div class="kps-product">
        <div class="kps-panel kps-gallery">
            <div class="kps-gallery__main">
                @if ($img)
                    <img src="{{ asset('storage/'.$img) }}" alt="{{ $product->name }}">
                @else
                    <span class="kps-card__placeholder" aria-hidden="true"><i class="fas fa-microchip"></i></span>
                @endif
            </div>
            @if ($product->images->isNotEmpty())
                <div class="kps-thumbs">
                    @foreach ($product->images as $image)
                        <img src="{{ asset('storage/'.$image->path) }}" alt="">
                    @endforeach
                </div>
            @endif
        </div>

        <div class="kps-panel">
            <div class="kps-product__meta">
                @if ($onSale)
                    <span class="kps-badge" style="position:static"><i class="fas fa-tag"></i> فروش ویژه {{ $product->discountPercent() }}%</span>
                @endif
                @if ($product->brand)
                    <a href="{{ route('shop.brand', $product->brand->slug) }}">{{ $product->brand->name }}</a>
                @endif
                @if ($product->sku)
                    <span style="color:var(--kpa-muted);font-size:.8rem">کد: {{ $product->sku }}</span>
                @endif
            </div>

            <h1 class="kps-product__title">{{ $product->name }}</h1>

            <div class="kps-price" style="margin-bottom:1rem">
                @if ($onSale)<span class="old">{{ number_format((float) $product->regular_price) }}</span>@endif
                <span class="now" style="font-size:1.35rem">{{ number_format((float) $price) }} تومان</span>
            </div>

            @if ($product->short_description)
                <p class="kps-product__desc">{{ $product->short_description }}</p>
            @endif

            <div class="kps-buybar">
                <input type="number" min="1" class="kpa-input kps-qty" wire:model="qty" aria-label="تعداد">
                <button type="button" class="kpa-btn kpa-btn--primary" wire:click="addToCart" @disabled(! $product->isPurchasable())>
                    <i class="fas fa-cart-plus"></i> افزودن به سبد
                </button>
                <button type="button" class="kpa-btn kpa-btn--outline" wire:click="toggleWishlist">
                    <i class="{{ $inWishlist ? 'fas' : 'far' }} fa-heart"></i>
                    {{ $inWishlist ? 'حذف علاقه‌مندی' : 'علاقه‌مندی' }}
                </button>
                <a href="{{ route('shop.compare', ['add' => $product->id]) }}" class="kpa-btn kpa-btn--ghost">
                    <i class="fas fa-balance-scale"></i> مقایسه
                </a>
            </div>

            @if (! $product->isPurchasable())
                <div class="kps-flash err">این محصول در حال حاضر قابل خرید نیست.</div>
            @endif
        </div>
    </div>

    @if ($product->description)
        <section class="kps-panel" style="margin-top:1.25rem">
            <h2 class="kps-panel__title">توضیحات</h2>
            <div class="prose" style="line-height:1.9;color:var(--kpa-text)">{!! $product->description !!}</div>
        </section>
    @endif

    @if ($product->attributeValues->isNotEmpty())
        <section class="kps-panel">
            <h2 class="kps-panel__title">مشخصات فنی</h2>
            <table class="kps-specs">
                @foreach ($product->attributeValues as $row)
                    <tr>
                        <th>{{ $row->attribute?->name }}</th>
                        <td>{{ $row->value?->value ?: $row->custom_value }}</td>
                    </tr>
                @endforeach
            </table>
        </section>
    @endif

    <section class="kps-panel">
        <h2 class="kps-panel__title">نظرات خریداران</h2>
        @forelse ($product->reviews as $review)
            <div class="kps-review">
                <div class="kps-review__head">
                    <strong>{{ $review->author_name ?: 'کاربر' }}</strong>
                    <span class="kps-stars">
                        @for ($i = 1; $i <= 5; $i++)
                            <i class="{{ $i <= $review->rating ? 'fas' : 'far' }} fa-star"></i>
                        @endfor
                    </span>
                </div>
                @if ($review->title)<div style="font-weight:700">{{ $review->title }}</div>@endif
                <p style="margin:.35rem 0 0;color:var(--kpa-muted);line-height:1.8">{{ $review->body }}</p>
            </div>
        @empty
            <p style="color:var(--kpa-muted);margin:0">هنوز نظری ثبت نشده؛ اولین نفر باشید.</p>
        @endforelse

        <div style="margin-top:1.15rem;display:grid;gap:.65rem;max-width:520px">
            <div class="kps-field" style="margin:0">
                <label>امتیاز</label>
                <select class="kpa-input" wire:model="rating">
                    @for ($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}">{{ $i }} ستاره</option>
                    @endfor
                </select>
            </div>
            <div class="kps-field" style="margin:0">
                <label>عنوان</label>
                <input class="kpa-input" wire:model="reviewTitle" placeholder="عنوان نظر">
            </div>
            <div class="kps-field" style="margin:0">
                <label>متن نظر</label>
                <textarea class="kpa-input" wire:model="reviewBody" rows="3" placeholder="تجربه خرید خود را بنویسید"></textarea>
            </div>
            <button type="button" class="kpa-btn kpa-btn--gold" wire:click="submitReview">
                <i class="fas fa-paper-plane"></i> ارسال نظر
            </button>
        </div>
    </section>

    @if ($similar->isNotEmpty())
        <section style="margin-top:2rem">
            <div class="kpa-heading kpa-heading--start" style="margin-bottom:1.25rem">
                <span class="eyebrow"><i class="fas fa-layer-group text-[0.6rem]"></i> پیشنهاد مرتبط</span>
                <h2 style="margin:0;font-size:1.25rem">محصولات مشابه</h2>
            </div>
            <div class="kps-grid">
                @foreach ($similar as $item)
                    @include('livewire.public.shop.partials.product-card', ['product' => $item])
                @endforeach
            </div>
        </section>
    @endif

    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $product->short_description,
            'sku' => $product->sku,
            'brand' => $product->brand?->name,
            'offers' => [
                '@type' => 'Offer',
                'priceCurrency' => 'IRR',
                'price' => $price,
                'availability' => $product->isPurchasable() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ],
        ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}
    </script>
</div>
