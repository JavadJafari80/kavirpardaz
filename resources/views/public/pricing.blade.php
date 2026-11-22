@extends('layouts.public')

@section('title_suffix', ' - پیکربندی قیمت')

@section('content')

    <div class="kpa-container kpa-section">
        <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">خانه</a>
            <span class="sep">/</span>
            <span class="current">پیکربندی قیمت</span>
        </nav>

        <x-public.software-banner
            title="پیکربندی قیمت نرم‌افزار و دریافت پیش‌فاکتور آنلاین"
            subtitle="نرم‌افزار، بسته‌ها، سیستم‌ها و ویژگی‌های اختیاری مورد نیاز خود را انتخاب کنید و قیمت را به‌صورت لحظه‌ای مشاهده کنید."
            calc-href="#kpa-calculator"
        />

        <div id="kpa-calculator">
            <livewire:public.pricing-configurator />
        </div>
    </div>

@endsection
