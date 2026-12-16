@extends('layouts.public')

@section('title_suffix', '')

@php
    $gallery = $product->images->map(fn ($image) => [
        'src' => $image->getUrl(),
        'alt' => $image->alt ?: $product->name,
    ])->filter(fn ($image) => filled($image['src']))->values();

    if ($gallery->isEmpty() && $product->heroImageUrl()) {
        $gallery = collect([['src' => $product->heroImageUrl(), 'alt' => $product->name]]);
    }

    $specs = is_array($product->specifications) ? $product->specifications : [];
    $features = array_values(array_filter((array) ($specs['features'] ?? [])));
    $uses = array_values(array_filter((array) ($specs['uses'] ?? [])));
    $audience = array_values(array_filter((array) ($specs['audience'] ?? [])));
    $eyebrow = filled($specs['eyebrow'] ?? null) ? (string) $specs['eyebrow'] : 'نسخه آموزشی · قیمت ثابت';
    $descriptionHtml = app(\Packages\Articles\Services\HtmlSanitizer::class)->sanitize((string) $product->description);
    $schemaImages = $gallery->pluck('src')->values()->all();
@endphp

@section('content')
    <div class="kpa-page kpa-edu-page" dir="rtl">
        <header class="kpa-page-hero kpa-edu-hero">
            <div class="kpa-page-wrap kpa-edu-hero__inner">
                <span class="kpa-page-hero__eyebrow">{{ $eyebrow }}</span>
                <h1>{{ $product->name }}</h1>
                <p>{{ $product->short_description }}</p>
            </div>
        </header>

        <div class="kpa-page-wrap kpa-page-section pt-0 pb-16">
            <div class="hidden md:block">
                <x-public.ui.breadcrumb :items="[
                    ['label' => 'صفحه اصلی', 'url' => route('home')],
                    ['label' => $product->category?->menuLabel() ?: 'نرم‌افزار', 'url' => route('home')],
                    ['label' => $product->name],
                ]" />
            </div>

            @if ($quoteError)
                <div class="kpa-edu-alert">{{ $quoteError }}</div>
            @endif

            <div class="kpa-edu">
                <div class="kpa-edu__main">
                    @if ($gallery->isNotEmpty())
                        <section class="kpa-edu-card kpa-edu-gallery" x-data="{ active: 0, shots: {{ \Illuminate\Support\Js::from($gallery) }} }">
                            <img class="kpa-edu-gallery__hero" src="{{ $gallery[0]['src'] }}" :src="shots[active].src" :alt="shots[active].alt" alt="{{ $gallery[0]['alt'] }}" width="1200" height="900">
                            @if ($gallery->count() > 1)
                                <div class="kpa-edu-gallery__thumbs">
                                    @foreach ($gallery as $index => $shot)
                                        <button type="button" class="kpa-edu-gallery__thumb" :class="{ 'is-active': active === {{ $index }} }" @click="active = {{ $index }}">
                                            <img src="{{ $shot['src'] }}" alt="{{ $shot['alt'] }}" width="160" height="120">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endif

                    @if (filled(trim(strip_tags(str_replace('&nbsp;', ' ', $descriptionHtml)))))
                        <section class="kpa-edu-card">
                            <h2>معرفی محصول</h2>
                            <div class="kpa-edu-copy">{!! $descriptionHtml !!}</div>
                        </section>
                    @endif

                    @if ($features !== [])
                        <section class="kpa-edu-card">
                            <h2>{{ $specs['features_title'] ?? 'امکانات' }}</h2>
                            <ul>
                                @foreach ($features as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    @if ($uses !== [])
                        <section class="kpa-edu-card">
                            <h2>{{ $specs['uses_title'] ?? 'کاربردها' }}</h2>
                            @if (! empty($specs['uses_intro']))
                                <p>{{ $specs['uses_intro'] }}</p>
                            @endif
                            <ul>
                                @foreach ($uses as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    @if ($audience !== [])
                        <section class="kpa-edu-card">
                            <h2>{{ $specs['audience_title'] ?? 'مخاطبان' }}</h2>
                            @if (! empty($specs['audience_intro']))
                                <p>{{ $specs['audience_intro'] }}</p>
                            @endif
                            <ul>
                                @foreach ($audience as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>

                <aside class="kpa-edu__buy">
                    @unless ($quoteError)
                        <livewire:public.fixed-product-purchase :slug="$product->slug" />
                    @endunless
                </aside>
            </div>
        </div>
    </div>

    @if ($quote)
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product->name,
                'description' => $product->meta_description ?: $product->short_description,
                'sku' => $product->sku,
                'image' => $schemaImages,
                'brand' => [
                    '@type' => 'Brand',
                    'name' => 'سپیدار سیستم',
                ],
                'offers' => [
                    '@type' => 'Offer',
                    'url' => route('products.show', ['slug' => $product->slug]),
                    'priceCurrency' => 'IRR',
                    'price' => (string) (int) round((float) $quote['total']),
                    'availability' => 'https://schema.org/InStock',
                ],
            ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}
        </script>
    @endif
@endsection

@push('styles')
    <style>
        .kpa-edu-hero { overflow: visible; }
        .kpa-edu-hero__inner { text-align: start; }
        .kpa-edu-hero h1,
        .kpa-edu-hero p {
            max-width: 46rem;
            white-space: normal;
            overflow-wrap: break-word;
            text-align: start;
        }
        .kpa-edu { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(280px, 0.8fr); gap: 1.25rem; align-items: start; margin-top: 1rem; }
        .kpa-edu__buy { position: sticky; top: 1rem; }
        .kpa-edu-card { background: #fff; border: 1px solid var(--kpa-border, #E5E9E4); border-radius: 1rem; padding: 1.1rem 1.2rem; margin-bottom: 1rem; color: var(--kpa-text, #13141C); }
        .kpa-edu-card h2 { margin: 0 0 0.7rem; font-size: 1.05rem; font-weight: 800; color: var(--kpa-green-dark, #042530); }
        .kpa-edu-card p { margin: 0 0 0.75rem; line-height: 1.9; font-size: 0.95rem; }
        .kpa-edu-copy { line-height: 1.9; font-size: 0.95rem; }
        .kpa-edu-copy > :last-child { margin-bottom: 0; }
        .kpa-edu-copy img { max-width: 100%; height: auto; }
        .kpa-edu-copy table { width: 100%; border-collapse: collapse; }
        .kpa-edu-copy td, .kpa-edu-copy th { border: 1px solid var(--kpa-border, #E5E9E4); padding: 0.45rem 0.6rem; }
        .kpa-edu-card ul { margin: 0; padding: 0; list-style: none; display: grid; gap: 0.55rem; }
        .kpa-edu-card li { position: relative; padding-inline-start: 1.15rem; line-height: 1.8; font-size: 0.92rem; }
        .kpa-edu-card li::before { content: ""; position: absolute; inset-inline-start: 0; top: 0.7rem; width: 0.45rem; height: 0.45rem; border-radius: 999px; background: var(--kpa-green, #076E57); }
        .kpa-edu-gallery__hero { width: 100%; height: 380px; object-fit: contain; object-position: center; background: #f4f6f3; border-radius: 0.8rem; display: block; }
        .kpa-edu-gallery__thumbs { display: flex; gap: 0.6rem; margin-top: 0.8rem; overflow-x: auto; }
        .kpa-edu-gallery__thumb { flex: 0 0 92px; border: 1px solid var(--kpa-border, #E5E9E4); border-radius: 0.7rem; padding: 0.2rem; background: #fff; cursor: pointer; }
        .kpa-edu-gallery__thumb.is-active { border-color: var(--kpa-green, #076E57); }
        .kpa-edu-gallery__thumb img { width: 100%; height: 68px; object-fit: contain; display: block; }
        .kpa-edu-alert { margin-top: 1rem; border: 1px solid #fecaca; background: #fef2f2; color: #991b1b; border-radius: 0.9rem; padding: 0.8rem 1rem; font-size: 0.9rem; }
        @media (max-width: 900px) {
            .kpa-edu { grid-template-columns: 1fr; }
            .kpa-edu__buy { position: static; order: -1; }
            .kpa-edu-gallery__hero { height: 240px; }
            .kpa-edu { padding-bottom: 4.5rem; }
        }
    </style>
@endpush
