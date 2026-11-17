@extends('layouts.public')

@section('title_suffix', ' - تسویه سفارش')

@section('content')
    <div class="kpa-container kpa-section">
        <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">صفحه اصلی</a>
            <span class="sep">/</span>
            <span class="current">تسویه سفارش</span>
        </nav>

        <section class="kpa-hero">
            <span class="kpa-hero-badge"><i class="fas fa-file-invoice"></i> بررسی نهایی و ثبت سفارش</span>
            <h1>تسویه سفارش</h1>
            <p>انتخاب‌های شما با موتور قیمت‌گذاری در سرور بازمحاسبه می‌شود؛ پس از ثبت سفارش وارد مرحله پرداخت می‌شوید.</p>
        </section>

        <livewire:public.checkout-form />
    </div>
@endsection
