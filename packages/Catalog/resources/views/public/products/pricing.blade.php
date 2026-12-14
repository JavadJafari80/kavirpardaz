@extends('layouts.public')

@section('title_suffix', ' - قیمت '.$product->name)

@push('styles')
    @vite(['resources/css/public/calculator-mobile.css'])
@endpush

@section('content')
    @php
        use App\Helpers\FormatHelper;

        $priceUpdatedAt = $product->currentPrice?->effective_from
            ?? $product->currentPrice?->updated_at
            ?? $product->updated_at;

        $subtitle = $product->short_description
            ?: 'سیستم‌های موردنیازتان را انتخاب کنید و قیمت، مالیات و مبلغ نهایی را همان لحظه مشاهده کنید.';

        $updatedLabel = $priceUpdatedAt
            ? FormatHelper::faDate($priceUpdatedAt)
            : FormatHelper::faDate(now());
    @endphp

    <div class="kpa-page kpa-page-pricing">
        <header class="kpa-calc-mhead">
            <div class="kpa-calc-mhead__inner">
                @php
                    $heroUrl = $product->heroImageUrl();
                    $mobileHero = \App\Support\SoftwareMobileHomeBanner::hasMobileArt($product)
                        ? \App\Support\SoftwareMobileHomeBanner::urlFor($product)
                        : null;
                @endphp
                @if ($heroUrl || $mobileHero)
                    <div class="kpa-calc-mhead__hero">
                        <picture>
                            @if ($mobileHero && $mobileHero !== $heroUrl)
                                <source media="(max-width: 767.98px)" srcset="{{ $mobileHero }}">
                            @endif
                            <img src="{{ $heroUrl ?: $mobileHero }}" alt="{{ $product->name }}" loading="lazy">
                        </picture>
                    </div>
                @endif
                <div class="kpa-calc-mhead__eyebrow">آخرین بروزرسانی قیمت‌ها: {{ $updatedLabel }}</div>
                <h1 class="kpa-calc-mhead__title">قیمت {{ $product->name }} و دریافت پیش‌فاکتور آنلاین</h1>
                <p class="kpa-calc-mhead__lead">{{ $subtitle }}</p>
                <div class="kpa-calc-mhead__actions">
                    <x-public.ui.btn href="#kpa-calculator" variant="primary">شروع محاسبه قیمت</x-public.ui.btn>
                    <x-public.ui.btn :href="route('consultation.booking')" variant="ghost">تماس با مشاور</x-public.ui.btn>
                    <x-public.ui.btn :href="route('consultation.booking')" variant="gold">نیازسنج هوشمند + پیش‌فاکتور</x-public.ui.btn>
                </div>
            </div>
        </header>

        <div class="kpa-page-wrap kpa-page-section pt-0 pb-16">
            <div class="hidden md:block">
                <x-public.ui.breadcrumb :items="[
                    ['label' => 'صفحه اصلی', 'url' => route('home')],
                    ['label' => 'نرم‌افزار'],
                    ['label' => 'قیمت '.$product->name],
                ]" />
            </div>

            <div id="kpa-calculator">
                @if ($product->calculator_type === \Packages\Catalog\Models\Product::CALCULATOR_DASHT)
                    <livewire:public.dasht-pricing :product-id="$product->id" :plan-id="$plan->id ?? null" />
                @elseif ($product->calculator_type === \Packages\Catalog\Models\Product::CALCULATOR_CLOUD)
                    <livewire:public.cloud-pricing :product-id="$product->id" />
                @else
                    <livewire:public.module-pricing :product-id="$product->id" :plan-id="$plan->id" />
                @endif
            </div>
        </div>
    </div>
@endsection