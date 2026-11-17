@extends('layouts.public')

@section('title_suffix', ' - قیمت '.$product->name)

@section('content')
    <div class="kpa-container kpa-section">
        <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">صفحه اصلی</a>
            <span class="sep">/</span>
            <span>محصولات</span>
            <span class="sep">/</span>
            <span class="current">قیمت {{ $product->name }}</span>
        </nav>

        <section class="kpa-hero">
            <span class="kpa-hero-badge"><i class="fas fa-calculator"></i> محاسبه آنلاین قیمت</span>
            <h1>قیمت {{ $product->name }}</h1>
            <p>{{ $product->short_description ?? 'ماژول‌های مورد نیاز خود را انتخاب کنید و قیمت را به‌صورت لحظه‌ای با مالیات و تخفیف مشاهده کنید.' }}</p>
        </section>

        {{-- The calculator is picked from the product's configured calculator type (admin managed). --}}
        @if ($product->calculator_type === \App\Models\Product::CALCULATOR_DASHT)
            <livewire:public.dasht-pricing :product-id="$product->id" :plan-id="$plan->id ?? null" />
        @elseif ($product->calculator_type === \App\Models\Product::CALCULATOR_CLOUD)
            <livewire:public.cloud-pricing :product-id="$product->id" />
        @else
            <livewire:public.module-pricing :product-id="$product->id" :plan-id="$plan->id" />
        @endif
    </div>
@endsection
