@extends('layouts.public')

@section('title_suffix', ' - انتخاب راهکار نرم‌افزاری')

@push('styles')
    @vite(['resources/css/public/pricing-hub.css'])
@endpush

@section('content')
    @php
        $itemList = [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'محصولات نرم‌افزاری کویر پرداز ارگ',
            'itemListElement' => collect($cards)->values()->map(function ($card, $index) {
                return [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $card['product']->name,
                    'url' => $card['meta']['primary']['url'],
                    'description' => $card['product']->short_description,
                ];
            })->all(),
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($itemList, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>

    <div class="kpa-page kpa-page-pricing-hub"
         x-data="{
            q: '',
            cat: 'all',
            matches(el) {
                const hay = (el.dataset.search || '').toLowerCase();
                const okQ = !this.q || hay.includes(this.q.trim().toLowerCase());
                const okC = this.cat === 'all' || el.dataset.category === this.cat;
                return okQ && okC;
            }
         }">
        <x-public.ui.page-hero
            eyebrow="کاتالوگ نرم‌افزار"
            title="راهکار مناسب کسب‌وکار خود را انتخاب کنید"
            lead="محصولات نرم‌افزاری کویر پرداز ارگ را بررسی کنید و متناسب با نیاز کسب‌وکارتان، راهکار مناسب را انتخاب کنید."
        >
            <x-public.ui.btn href="#software-hub-grid" variant="primary">مشاهده محصولات</x-public.ui.btn>
            <x-public.ui.btn :href="route('consultation.booking')" variant="ghost">مشاوره تخصصی</x-public.ui.btn>
        </x-public.ui.page-hero>

        <div class="kpa-page-wrap kpa-page-section pt-0 pb-16">
            <x-public.ui.breadcrumb :items="[
                ['label' => 'خانه', 'url' => route('home')],
                ['label' => 'محصولات نرم‌افزاری'],
            ]" />

            <div class="kpa-hub-toolbar">
                <label class="kpa-hub-search">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" x-model.debounce.200ms="q" placeholder="جستجوی نام محصول…" aria-label="جستجوی محصول">
                </label>

                <div class="kpa-hub-filters" role="tablist" aria-label="فیلتر دسته‌بندی">
                    <button type="button" class="kpa-hub-chip" :class="cat === 'all' && 'is-active'" @click="cat = 'all'">همه</button>
                    @foreach($categories as $category)
                        <button
                            type="button"
                            class="kpa-hub-chip"
                            :class="cat === '{{ $category->id }}' && 'is-active'"
                            @click="cat = '{{ $category->id }}'"
                        >{{ $category->name }}</button>
                    @endforeach
                </div>
            </div>

            <div id="software-hub-grid" class="kpa-hub-grid">
                @forelse($cards as $card)
                    @php
                        $product = $card['product'];
                        $meta = $card['meta'];
                        $image = $card['image'];
                        $searchBlob = trim(($product->name.' '.$product->short_description.' '.$product->menu_title.' '.($product->category?->name ?? '')));
                    @endphp
                    <article
                        class="kpa-hub-card kpa-hub-card--{{ $meta['tone'] }}"
                        data-category="{{ $product->category_id ?: 'none' }}"
                        data-search="{{ $searchBlob }}"
                        x-show="matches($el)"
                    >
                        <div class="kpa-hub-card__media">
                            @if($meta['logo'])
                                <img class="kpa-hub-card__logo" src="{{ asset($meta['logo']) }}" alt="لوگو {{ $product->name }}" loading="lazy">
                            @elseif($image)
                                <img class="kpa-hub-card__photo" src="{{ $image }}" alt="{{ $product->name }}" loading="lazy">
                            @else
                                <span class="kpa-hub-card__fallback"><i class="fas fa-cube"></i></span>
                            @endif
                            <span class="kpa-hub-card__badge">{{ $meta['badge'] }}</span>
                        </div>

                        <div class="kpa-hub-card__body">
                            @if($product->category)
                                <span class="kpa-hub-card__cat">{{ $product->category->name }}</span>
                            @endif
                            <h2>{{ $product->name }}</h2>
                            <p>{{ $product->short_description ?: 'برای مشاهده مسیر خرید یا مشاوره، یکی از گزینه‌های زیر را انتخاب کنید.' }}</p>

                            <div class="kpa-hub-card__ctas">
                                <a href="{{ $meta['primary']['url'] }}" class="kpa-hub-btn kpa-hub-btn--primary">
                                    {{ $meta['primary']['label'] }}
                                    <i class="fas fa-arrow-left"></i>
                                </a>
                                @if(!empty($meta['secondary']))
                                    <a href="{{ $meta['secondary']['url'] }}" class="kpa-hub-btn kpa-hub-btn--ghost">
                                        {{ $meta['secondary']['label'] }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="kpa-hub-empty">
                        <h2>محصولی برای نمایش وجود ندارد</h2>
                        <p>در حال حاضر محصول نرم‌افزاری منتشرشده‌ای ثبت نشده است.</p>
                        <a href="{{ route('consultation.booking') }}" class="kpa-hub-btn kpa-hub-btn--primary">درخواست مشاوره</a>
                    </div>
                @endforelse
            </div>

            <p class="kpa-hub-empty-filter" x-show="q || cat !== 'all'" x-cloak
               x-text="'اگر نتیجه‌ای نمی‌بینید، عبارت جستجو یا فیلتر را تغییر دهید.'"></p>

            <aside class="kpa-hub-aside">
                <div>
                    <h3>پیش‌فاکتور ترکیبی نیاز دارید؟</h3>
                    <p>اگر می‌خواهید چند محصول را در یک پیکربندی واحد انتخاب کنید، از ویزارد پیشرفته استفاده کنید.</p>
                </div>
                <a href="{{ route('pricing.configurator') }}" class="kpa-hub-btn kpa-hub-btn--ghost">
                    پیکربندی ترکیبی قیمت
                    <i class="fas fa-sliders-h"></i>
                </a>
            </aside>
        </div>
    </div>
@endsection
