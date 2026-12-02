@include('livewire.public.shop.partials.shop-assets')

<div class="kpa-page">
    <x-public.ui.page-hero
        eyebrow="دسته‌بندی"
        :title="$category->name"
        :lead="$category->description"
    />

    <div class="kpa-container kps-page">
    <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('home') }}">خانه</a>
        <span class="sep">/</span>
        <a href="{{ route('shop.index') }}">سخت‌افزار</a>
        <span class="sep">/</span>
        <span class="current">{{ $category->name }}</span>
    </nav>

    @include('livewire.public.shop.partials.shop-toolbar', ['current' => 'shop'])

    <div class="kps-results-head">
        <h2>محصولات این دسته</h2>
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
            محصولی در این دسته نیست.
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
</div>
