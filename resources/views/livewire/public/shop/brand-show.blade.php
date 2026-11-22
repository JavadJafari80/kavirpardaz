@include('livewire.public.shop.partials.shop-assets')

<div class="kpa-container kps-page">
    <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('home') }}">خانه</a>
        <span class="sep">/</span>
        <a href="{{ route('shop.index') }}">سخت‌افزار</a>
        <span class="sep">/</span>
        <span class="current">{{ $brand->name }}</span>
    </nav>

    @include('livewire.public.shop.partials.shop-toolbar', ['current' => 'shop'])

    <section class="kpa-hero" style="margin-bottom:1.5rem;padding:2.25rem 1.5rem">
        <span class="kpa-hero-badge"><i class="fas fa-trademark"></i> برند</span>
        <h1>{{ $brand->name }}</h1>
        @if ($brand->description)
            <p>{{ $brand->description }}</p>
        @endif
    </section>

    <div class="kps-results-head">
        <h2>محصولات {{ $brand->name }}</h2>
        @include('livewire.public.shop.partials.sort-menu', [
            'sort' => $sort,
            'sortOptions' => [
                'newest' => 'جدیدترین',
                'price_asc' => 'ارزان‌ترین',
                'price_desc' => 'گران‌ترین',
            ],
        ])
    </div>

    @if ($products->isEmpty())
        <div class="kps-empty">
            <i class="fas fa-box-open"></i>
            محصولی از این برند نیست.
            <div class="mt-3">
                <a href="{{ route('shop.index') }}" class="kpa-btn kpa-btn--soft kpa-btn--sm">بازگشت به سخت‌افزار</a>
            </div>
        </div>
    @else
        <div class="kps-grid">
            @foreach ($products as $product)
                @include('livewire.public.shop.partials.product-card', ['product' => $product])
            @endforeach
        </div>
        <div class="mt-6">{{ $products->links('vendor.pagination.kpa') }}</div>
    @endif
</div>
