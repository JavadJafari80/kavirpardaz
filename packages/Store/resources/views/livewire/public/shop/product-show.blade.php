@php
    $images = $product->images->isNotEmpty()
        ? $product->images
        : collect($product->primaryImage ? [$product->primaryImage] : []);
    $onSale = $product->saleIsActive();
    $selectedVariation = $variationId
        ? $product->variations->firstWhere('id', $variationId)
        : null;
    $price = $selectedVariation
        ? $selectedVariation->effectiveUnitPrice($product->effectiveUnitPrice())
        : $product->effectiveUnitPrice();
    $regularForDisplay = $selectedVariation && $selectedVariation->price !== null
        ? (string) $selectedVariation->price
        : (string) $product->regular_price;
    $showOldPrice = $onSale || ($selectedVariation && $selectedVariation->sale_price !== null && $selectedVariation->price !== null
        && (float) $selectedVariation->sale_price < (float) $selectedVariation->price);
    $disc = $product->discountPercent();
    $sellable = $product->sellableQty();
    $lowStock = $product->manage_stock && $sellable > 0 && $sellable <= max(1, (int) ($product->low_stock_threshold ?: 5));
    $primaryCategory = $product->categories->first(fn ($c) => (bool) ($c->pivot->is_primary ?? false))
        ?? $product->categories->first();
    $activeVariations = $product->variations->where('is_active', true)->values();
    $specPreview = $product->attributeValues->take(4);
    $approvedReviews = $approvedReviews ?? $product->approvedReviews;
    $avgRating = $approvedReviews->avg('rating');
    $reviewCount = $approvedReviews->count();
    $ratingBuckets = [];
    for ($star = 5; $star >= 1; $star--) {
        $ratingBuckets[$star] = $approvedReviews->where('rating', $star)->count();
    }
    $needsInquiry = $product->requiresPriceInquiry()
        || ($selectedVariation && (float) $price <= 0);
@endphp
@include('livewire.public.shop.partials.shop-assets')

<div>
{{-- ========== Mobile PDP ========== --}}
<div class="kpa-pdp md:hidden"
     x-data="{
        slide: 0,
        descOpen: false,
        specsOpen: false,
        total: {{ max(1, $images->count()) }}
     }">

    @if (session('success'))
        <div class="kpa-pdp__flash">{{ session('success') }}</div>
    @endif

    {{-- Gallery --}}
    <div class="kpa-pdp__gallery">
        <div class="kpa-pdp__slides"
             @touchstart.passive="window.__pdpX = $event.changedTouches[0].screenX"
             @touchend.passive="
                const dx = $event.changedTouches[0].screenX - (window.__pdpX || 0);
                if (Math.abs(dx) > 40) { slide = dx > 0 ? Math.max(0, slide - 1) : Math.min(total - 1, slide + 1); }
             ">
            @forelse ($images as $index => $image)
                <div class="kpa-pdp__slide" x-show="slide === {{ $index }}" x-cloak>
                    <img src="{{ asset('storage/'.$image->path) }}" alt="{{ $product->name }}" @if($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                </div>
            @empty
                <div class="kpa-pdp__slide kpa-pdp__slide--empty" x-show="slide === 0">
                    <i class="fas fa-microchip" aria-hidden="true"></i>
                </div>
            @endforelse
        </div>

        @if ($images->count() > 1)
            <div class="kpa-pdp__dots" role="tablist" aria-label="گالری تصاویر">
                @foreach ($images as $index => $image)
                    <button type="button"
                            class="kpa-pdp__dot"
                            :class="{ 'is-active': slide === {{ $index }} }"
                            @click="slide = {{ $index }}"
                            aria-label="تصویر {{ $index + 1 }}"></button>
                @endforeach
            </div>
        @endif
    </div>

    @if ($onSale && $disc)
        <div class="kpa-pdp__promo">
            <i class="fas fa-tag" aria-hidden="true"></i>
            فروش ویژه — {{ $disc }}٪ تخفیف
        </div>
    @endif

    <div class="kpa-pdp__body">
        <nav class="kpa-pdp__crumbs" aria-label="مسیر صفحه">
            <a href="{{ route('shop.index') }}">فروشگاه</a>
            @if ($primaryCategory)
                <span>›</span>
                <a href="{{ route('shop.category', $primaryCategory->slug) }}">{{ $primaryCategory->name }}</a>
            @endif
            @if ($product->brand)
                <span>›</span>
                <a href="{{ route('shop.brand', $product->brand->slug) }}">{{ $product->brand->name }}</a>
            @endif
        </nav>

        @if ($product->brand || $primaryCategory)
            <div class="kpa-pdp__brandline">
                @if ($product->brand)
                    <a href="{{ route('shop.brand', $product->brand->slug) }}">{{ $product->brand->name }}</a>
                @endif
                @if ($product->brand && $primaryCategory)<span>›</span>@endif
                @if ($primaryCategory)
                    <a href="{{ route('shop.category', $primaryCategory->slug) }}">{{ $primaryCategory->name }}</a>
                @endif
            </div>
        @endif

        <h1 class="kpa-pdp__title">{{ $product->name }}</h1>

        @if ($reviewCount > 0)
            <div class="kpa-pdp__rating">
                <i class="fas fa-star" aria-hidden="true"></i>
                <strong>{{ number_format((float) $avgRating, 1) }}</strong>
                <span>({{ $reviewCount }} امتیاز)</span>
                <a href="#kpa-pdp-reviews">{{ $reviewCount }} نظر <i class="fas fa-chevron-left"></i></a>
            </div>
        @endif

        @if ($needsInquiry)
            <div class="kpa-pdp__stock">
                <i class="fas fa-headset" aria-hidden="true"></i>
                برای اطلاع از قیمت و موجودی، استعلام بگیرید
            </div>
        @elseif ($lowStock)
            <div class="kpa-pdp__stock kpa-pdp__stock--low">
                <i class="fas fa-truck" aria-hidden="true"></i>
                تنها {{ $sellable }} عدد باقی‌مانده در انبار
            </div>
        @elseif ($product->isPurchasable())
            <div class="kpa-pdp__stock">
                <i class="fas fa-truck" aria-hidden="true"></i>
                موجود و آماده ارسال
            </div>
        @else
            <div class="kpa-pdp__stock kpa-pdp__stock--out">
                <i class="fas fa-circle-xmark" aria-hidden="true"></i>
                در حال حاضر ناموجود
            </div>
        @endif

        @if ($product->sku)
            <div class="kpa-pdp__sku">کد کالا: <span dir="ltr">{{ $product->sku }}</span></div>
        @endif

        @if ($activeVariations->isNotEmpty())
            <div class="kpa-pdp__vars">
                <div class="kpa-pdp__vars-label">
                    گزینه:
                    <strong>{{ $selectedVariation?->label ?? 'انتخاب کنید' }}</strong>
                </div>
                <div class="kpa-pdp__vars-row">
                    @foreach ($activeVariations as $variation)
                        <button type="button"
                                class="kpa-pdp__var {{ $variationId === $variation->id ? 'is-active' : '' }}"
                                wire:click="selectVariation({{ $variation->id }})"
                                @disabled($variation->manage_stock && (int) $variation->stock_qty <= 0 && ! $product->allow_backorder)>
                            @if ($variation->image_path)
                                <img src="{{ asset('storage/'.$variation->image_path) }}" alt="">
                            @endif
                            <span>{{ $variation->label }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($specPreview->isNotEmpty())
            <section class="kpa-pdp__section">
                <div class="kpa-pdp__section-head">
                    <h2>ویژگی‌های محصول</h2>
                    <button type="button" class="kpa-pdp__link" @click="specsOpen = true; document.getElementById('kpa-pdp-specs')?.scrollIntoView({behavior:'smooth'})">
                        مشاهده همه ویژگی‌ها <i class="fas fa-chevron-left"></i>
                    </button>
                </div>
                <div class="kpa-pdp__feat-grid">
                    @foreach ($specPreview as $row)
                        <div class="kpa-pdp__feat">
                            <i class="fas fa-chevron-left" aria-hidden="true"></i>
                            <small>{{ $row->attribute?->name }}</small>
                            <strong>{{ $row->value?->value ?: $row->custom_value }}</strong>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <div class="kpa-pdp__band"></div>

    @if ($product->short_description || $product->description)
        <section class="kpa-pdp__section kpa-pdp__section--pad">
            <h2>معرفی محصول</h2>
            @if ($product->short_description)
                <p class="kpa-pdp__intro">{{ $product->short_description }}</p>
            @endif
            @if ($product->description)
                <div class="kpa-pdp__desc" :class="{ 'is-open': descOpen }">
                    {!! $descriptionHtml !!}
                </div>
                <button type="button" class="kpa-pdp__more" @click="descOpen = !descOpen">
                    <span x-text="descOpen ? 'بستن' : 'مشاهده بیشتر'"></span>
                    <i class="fas fa-chevron-down" :class="{ 'is-open': descOpen }"></i>
                </button>
            @endif
        </section>
        <div class="kpa-pdp__band"></div>
    @endif

    @if ($product->attributeValues->isNotEmpty())
        <section class="kpa-pdp__section kpa-pdp__section--pad" id="kpa-pdp-specs">
            <h2>ویژگی‌های محصول</h2>
            <div class="kpa-pdp__specs">
                @foreach ($product->attributeValues as $row)
                    <div class="kpa-pdp__spec-row">
                        <span>{{ $row->attribute?->name }}</span>
                        <strong>{{ $row->value?->value ?: $row->custom_value }}</strong>
                    </div>
                @endforeach
            </div>
        </section>
        <div class="kpa-pdp__band"></div>
    @endif

    @if ($product->brand)
        <section class="kpa-pdp__section kpa-pdp__section--pad">
            <h2>فروشنده</h2>
            <a href="{{ route('shop.brand', $product->brand->slug) }}" class="kpa-pdp__seller">
                <div>
                    <strong>{{ $product->brand->name }}</strong>
                    <span class="kpa-pdp__seller-badge"><i class="fas fa-circle-check"></i> نماینده معتبر</span>
                </div>
                <i class="fas fa-chevron-left"></i>
            </a>
        </section>
        <div class="kpa-pdp__band"></div>
    @endif

    <section class="kpa-pdp__section kpa-pdp__section--pad" id="kpa-pdp-reviews">
        <div class="kpa-pdp__section-head">
            <h2>نظرات خریداران</h2>
            @if ($reviewCount > 0)
                <span class="kpa-pdp__review-count-link">
                    مشاهده {{ \App\Helpers\FormatHelper::faNum($reviewCount) }} نظر
                    <i class="fas fa-chevron-left" aria-hidden="true"></i>
                </span>
            @endif
        </div>

        <div class="kpa-pdp__review-headline">
            <strong>{{ $reviewCount > 0 ? \App\Helpers\FormatHelper::faNumber($avgRating, 1) : '—' }}</strong>
            <i class="fas fa-star" aria-hidden="true"></i>
            <span>(از {{ \App\Helpers\FormatHelper::faNum($reviewCount) }} امتیاز)</span>
        </div>

        @if ($approvedReviews->isNotEmpty())
            <div class="kpa-pdp__review-rail" role="list" aria-label="نظرات خریداران">
                @foreach ($approvedReviews->take(8) as $review)
                    <article class="kpa-pdp__review-card" role="listitem">
                        <div class="kpa-pdp__review-card-top">
                            <div class="kpa-pdp__stars kpa-pdp__stars--sm" aria-label="{{ \App\Helpers\FormatHelper::faNum($review->rating) }} از ۵">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="{{ $i <= $review->rating ? 'fas' : 'far' }} fa-star"></i>
                                @endfor
                            </div>
                            <span class="kpa-pdp__review-badge">خریدار</span>
                        </div>
                        <div class="kpa-pdp__review-card-meta">
                            <strong>{{ $review->author_name ?: 'کاربر' }}</strong>
                            <time>{{ \App\Helpers\FormatHelper::faDate($review->created_at) }}</time>
                        </div>
                        @if ($review->title)
                            <div class="kpa-pdp__review-title">{{ $review->title }}</div>
                        @endif
                        <p>{{ $review->body }}</p>
                    </article>
                @endforeach
            </div>
        @else
            <p class="kpa-pdp__muted">هنوز نظری ثبت نشده؛ اولین نفر باشید.</p>
        @endif

        <button type="button" class="kpa-pdp__review-add-btn" wire:click="openReviewSheet">
            افزودن نظر جدید
        </button>
    </section>

    @if ($similar->isNotEmpty())
        <div class="kpa-pdp__band"></div>
        <section class="kpa-pdp__section kpa-pdp__section--pad">
            <div class="kpa-pdp__section-head">
                <h2>محصولات مشابه</h2>
                <a href="{{ route('shop.index') }}" class="kpa-pdp__link">مشاهده همه <i class="fas fa-chevron-left"></i></a>
            </div>
            <div class="kpa-pdp__similar">
                @foreach ($similar as $item)
                    @php
                        $simImg = $item->primaryImage?->path;
                        $simSale = $item->saleIsActive();
                        $simPrice = $item->effectiveUnitPrice();
                        $simInquiry = $item->requiresPriceInquiry();
                    @endphp
                    <a href="{{ route('shop.product', $item->slug) }}" class="kpa-app-pcard">
                        <div class="kpa-app-pcard__media">
                            @if ($simImg)
                                <img src="{{ asset('storage/'.$simImg) }}" alt="{{ $item->name }}" loading="lazy">
                            @else
                                <i class="fas fa-microchip"></i>
                            @endif
                        </div>
                        <div class="kpa-app-pcard__body">
                            <h4>{{ $item->name }}</h4>
                            <div class="kpa-app-pcard__price">
                                <div>
                                    @if ($simInquiry)
                                        <div class="now">استعلام قیمت</div>
                                    @else
                                        @if ($simSale)<div class="old">{{ number_format((float) $item->regular_price) }}</div>@endif
                                        <div class="now">{{ number_format((float) $simPrice) }} <small>تومان</small></div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Sticky purchase bar --}}
    <div class="kpa-pdp__buybar" aria-label="خرید">
        @if ($lowStock)
            <div class="kpa-pdp__buybar-stock">
                <i class="fas fa-truck" aria-hidden="true"></i>
                تنها {{ $sellable }} عدد باقی‌مانده در انبار
            </div>
        @endif
        <div class="kpa-pdp__buybar-main">
            <div class="kpa-pdp__buybar-price">
                @if ($needsInquiry)
                    <strong><span class="num">استعلام قیمت</span></strong>
                @else
                    @if ($showOldPrice)
                        <span class="old">{{ number_format((float) $regularForDisplay) }}</span>
                    @endif
                    <strong>
                        <span class="num">{{ number_format((float) $price) }}</span>
                        <small>تومان</small>
                    </strong>
                @endif
            </div>
            @if ($needsInquiry)
                <a href="{{ $product->priceInquiryUrl() }}" class="kpa-pdp__buybar-cta">
                    استعلام قیمت
                </a>
            @else
                <button type="button"
                        class="kpa-pdp__buybar-cta"
                        wire:click="addToCart"
                        @disabled(! $product->isPurchasable())>
                    افزودن به سبد خرید
                </button>
            @endif
        </div>
        @if (! $needsInquiry)
            <div class="kpa-pdp__buybar-qty" x-data>
                <span>تعداد</span>
                <div class="kpa-app-qty">
                    <button type="button" @click="$wire.set('qty', Math.max(1, (Number($wire.qty) || 1) - 1))" aria-label="کاهش">−</button>
                    <input type="number" min="1" wire:model="qty" aria-label="تعداد">
                    <button type="button" @click="$wire.set('qty', (Number($wire.qty) || 1) + 1)" aria-label="افزایش">+</button>
                </div>
                <button type="button" class="kpa-pdp__wish" wire:click="toggleWishlist" aria-label="علاقه‌مندی">
                    <i class="{{ $inWishlist ? 'fas' : 'far' }} fa-heart"></i>
                </button>
            </div>
        @else
            <div class="kpa-pdp__buybar-qty">
                <button type="button" class="kpa-pdp__wish" wire:click="toggleWishlist" aria-label="علاقه‌مندی">
                    <i class="{{ $inWishlist ? 'fas' : 'far' }} fa-heart"></i>
                </button>
            </div>
        @endif
        @if (! $needsInquiry && ! $product->isPurchasable())
            <div class="kpa-pdp__buybar-err">این محصول در حال حاضر قابل خرید نیست.</div>
        @endif
    </div>
</div>

{{-- ========== Desktop PDP (unchanged structure) ========== --}}
<div class="kpa-page hidden md:block">
    <x-public.ui.page-hero
        :eyebrow="$product->brand?->name ?? 'محصول'"
        :title="$product->name"
        :lead="$product->short_description"
    />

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
                @php $img = $product->primaryImage?->path ?? $product->images->first()?->path; @endphp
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

            <h2 class="kps-product__title">{{ $product->name }}</h2>

            @if ($activeVariations->isNotEmpty())
                <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1rem">
                    @foreach ($activeVariations as $variation)
                        <button type="button"
                                class="kpa-btn {{ $variationId === $variation->id ? 'kpa-btn--primary' : 'kpa-btn--outline' }} kpa-btn--sm"
                                wire:click="selectVariation({{ $variation->id }})">
                            {{ $variation->label }}
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="kps-price" style="margin-bottom:1rem">
                @if ($needsInquiry)
                    <span class="now" style="font-size:1.35rem">استعلام قیمت</span>
                @else
                    @if ($showOldPrice)<span class="old">{{ number_format((float) $regularForDisplay) }}</span>@endif
                    <span class="now" style="font-size:1.35rem">{{ number_format((float) $price) }} تومان</span>
                @endif
            </div>

            @if ($product->short_description)
                <p class="kps-product__desc">{{ $product->short_description }}</p>
            @endif

            <div class="kps-buybar">
                @if ($needsInquiry)
                    <a href="{{ $product->priceInquiryUrl() }}" class="kpa-btn kpa-btn--primary">
                        <i class="fas fa-headset"></i> استعلام قیمت
                    </a>
                @else
                    <input type="number" min="1" class="kpa-input kps-qty" wire:model="qty" aria-label="تعداد">
                    <button type="button" class="kpa-btn kpa-btn--primary" wire:click="addToCart" @disabled(! $product->isPurchasable())>
                        <i class="fas fa-cart-plus"></i> افزودن به سبد
                    </button>
                @endif
                <button type="button" class="kpa-btn kpa-btn--outline" wire:click="toggleWishlist">
                    <i class="{{ $inWishlist ? 'fas' : 'far' }} fa-heart"></i>
                    {{ $inWishlist ? 'حذف علاقه‌مندی' : 'علاقه‌مندی' }}
                </button>
                <a href="{{ route('shop.compare', ['add' => $product->id]) }}" class="kpa-btn kpa-btn--ghost">
                    <i class="fas fa-balance-scale"></i> مقایسه
                </a>
            </div>

            @if (! $needsInquiry && ! $product->isPurchasable())
                <div class="kps-flash err">این محصول در حال حاضر قابل خرید نیست.</div>
            @endif
        </div>
    </div>

    @if ($product->description)
        <section class="kps-panel" style="margin-top:1.25rem">
            <h2 class="kps-panel__title">توضیحات</h2>
            <div class="prose" style="line-height:1.9;color:var(--kpa-text)">{!! $descriptionHtml !!}</div>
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

    <section class="kps-panel kps-reviews" id="kps-reviews">
        <div class="kps-reviews__head">
            <h2 class="kps-panel__title" style="margin:0">نظرات خریداران</h2>
            <button type="button" class="kpa-btn kpa-btn--ghost" wire:click="openReviewSheet">
                <i class="fas fa-pen" aria-hidden="true"></i> افزودن نظر
            </button>
        </div>

        <div class="kps-reviews__summary">
            <div class="kps-reviews__score">
                <strong>{{ $reviewCount > 0 ? \App\Helpers\FormatHelper::faNumber($avgRating, 1) : '—' }}</strong>
                <div class="kps-stars" aria-hidden="true">
                    @for ($i = 1; $i <= 5; $i++)
                        <i class="{{ $reviewCount > 0 && $i <= round((float) $avgRating) ? 'fas' : 'far' }} fa-star"></i>
                    @endfor
                </div>
                <span>از مجموع {{ \App\Helpers\FormatHelper::faNum($reviewCount) }} نظر</span>
            </div>
            <div class="kps-reviews__bars">
                @foreach ($ratingBuckets as $star => $count)
                    @php $pct = $reviewCount > 0 ? round(($count / $reviewCount) * 100) : 0; @endphp
                    <div class="kps-reviews__bar">
                        <span>{{ \App\Helpers\FormatHelper::faNum($star) }} <i class="fas fa-star"></i></span>
                        <div class="kps-reviews__bar-track"><em style="width:{{ $pct }}%"></em></div>
                        <b>{{ \App\Helpers\FormatHelper::faNum($count) }}</b>
                    </div>
                @endforeach
            </div>
        </div>

        @forelse ($approvedReviews as $review)
            <div class="kps-review">
                <div class="kps-review__user">
                    <span class="kps-review__avatar" aria-hidden="true">{{ \App\Helpers\FormatHelper::initialLetter($review->author_name ?: 'ک') }}</span>
                    <div>
                        <strong>{{ $review->author_name ?: 'کاربر' }}</strong>
                        <div class="kps-stars">
                            @for ($i = 1; $i <= 5; $i++)
                                <i class="{{ $i <= $review->rating ? 'fas' : 'far' }} fa-star"></i>
                            @endfor
                        </div>
                    </div>
                    <time>{{ \App\Helpers\FormatHelper::faDate($review->created_at) }}</time>
                </div>
                @if ($review->title)<div class="kps-review__title">{{ $review->title }}</div>@endif
                <p>{{ $review->body }}</p>
            </div>
        @empty
            <p style="color:var(--kpa-muted);margin:0">هنوز نظری ثبت نشده؛ اولین نفر باشید.</p>
        @endforelse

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
        ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}
    </script>
    </div>
</div>

@if ($showReviewSheet)
    <div class="kpa-pdp__sheet-scrim" wire:click="closeReviewSheet" aria-hidden="true"></div>
    <div class="kpa-pdp__sheet" role="dialog" aria-modal="true" aria-labelledby="kpa-review-sheet-title">
        <div class="kpa-pdp__sheet-handle" aria-hidden="true"></div>
        <div class="kpa-pdp__sheet-head">
            <h3 id="kpa-review-sheet-title">ثبت نظر</h3>
            <button type="button" class="kpa-pdp__sheet-close" wire:click="closeReviewSheet" aria-label="بستن">
                <i class="fas fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="kpa-pdp__sheet-body">
            <div class="kpa-pdp__star-picker">
                <span class="kpa-pdp__star-picker-label">امتیاز شما</span>
                <div class="kpa-pdp__star-picker-row" role="radiogroup" aria-label="انتخاب امتیاز از ۱ تا ۵">
                    @for ($i = 1; $i <= 5; $i++)
                        <button
                            type="button"
                            class="kpa-pdp__star-btn {{ $i <= $rating ? 'is-active' : '' }}"
                            wire:click="setRating({{ $i }})"
                            role="radio"
                            aria-checked="{{ $i === $rating ? 'true' : 'false' }}"
                            aria-label="{{ \App\Helpers\FormatHelper::faNum($i) }} ستاره"
                        >
                            <i class="{{ $i <= $rating ? 'fas' : 'far' }} fa-star" aria-hidden="true"></i>
                        </button>
                    @endfor
                </div>
                @error('rating') <p class="kpa-pdp__field-error">{{ $message }}</p> @enderror
            </div>
            <div class="kps-field" style="margin:0">
                <label>عنوان <small>(اختیاری)</small></label>
                <input class="kpa-input" wire:model="reviewTitle" placeholder="مثلاً کیفیت عالی">
            </div>
            <div class="kps-field" style="margin:0">
                <label>متن نظر</label>
                <textarea class="kpa-input" wire:model="reviewBody" rows="3" placeholder="تجربه خرید خود را بنویسید"></textarea>
                @error('body') <p class="kpa-pdp__field-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="kpa-pdp__sheet-foot">
            <button type="button" class="kpa-pdp__sheet-submit" wire:click="submitReview" wire:loading.attr="disabled">
                <i class="fas fa-paper-plane" aria-hidden="true"></i>
                ارسال نظر
            </button>
        </div>
    </div>
@endif
</div>
