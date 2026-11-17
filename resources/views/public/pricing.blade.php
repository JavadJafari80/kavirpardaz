@extends('layouts.public')

@section('title_suffix', ' - پیکربندی قیمت')

@section('content')

    <div class="kpa-container kpa-section">
        <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">خانه</a>
            <span class="sep">/</span>
            <span class="current">پیکربندی قیمت</span>
        </nav>

        <section class="kpa-hero">
            <span class="kpa-hero-badge"><i class="fas fa-calculator"></i> محاسبه فوری و بدون نیاز به ثبت‌نام</span>
            <h1>پیکربندی قیمت سفارشی</h1>
            <p>نرم‌افزار، بسته‌ها، سیستم‌ها و ویژگی‌های اختیاری مورد نیاز خود را انتخاب کنید و قیمت را به‌صورت لحظه‌ای مشاهده کنید</p>
        </section>

        <livewire:public.pricing-configurator />
    </div>

@endsection
