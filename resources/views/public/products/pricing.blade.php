@extends('layouts.public')

@section('title_suffix', ' - قیمت '.$product->name)

@section('content')
    @php
        $priceUpdatedAt = $product->currentPrice?->effective_from
            ?? $product->currentPrice?->updated_at
            ?? $product->updated_at;

        $subtitle = $product->short_description
            ?: 'سیستم‌های موردنیازتان را انتخاب کنید و قیمت، مالیات و مبلغ نهایی را همان لحظه مشاهده کنید.';
    @endphp

    <div class="kpa-container kpa-section">
        <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">صفحه اصلی</a>
            <span class="sep">/</span>
            <span>نرم‌افزار</span>
            <span class="sep">/</span>
            <span class="current">قیمت {{ $product->name }}</span>
        </nav>

        <x-public.software-banner
            :title="'قیمت نرم‌افزار '.$product->name.' و دریافت پیش‌فاکتور آنلاین'"
            :subtitle="$subtitle"
            :price-updated-at="$priceUpdatedAt"
            calc-href="#kpa-calculator"
        />

        <div id="kpa-calculator">
            {{-- The calculator is picked from the product's configured calculator type (admin managed). --}}
            @if ($product->calculator_type === \App\Models\Product::CALCULATOR_DASHT)
                <livewire:public.dasht-pricing :product-id="$product->id" :plan-id="$plan->id ?? null" />
            @elseif ($product->calculator_type === \App\Models\Product::CALCULATOR_CLOUD)
                <livewire:public.cloud-pricing :product-id="$product->id" />
            @else
                <livewire:public.module-pricing :product-id="$product->id" :plan-id="$plan->id" />
            @endif
        </div>
    </div>
@endsection
