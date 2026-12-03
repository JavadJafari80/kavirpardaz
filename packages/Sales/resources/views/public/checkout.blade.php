@extends('layouts.public')

@section('title_suffix', ' - تسویه سفارش')

@section('content')
    <div class="kpa-page">
        <x-public.ui.page-hero
            eyebrow="بررسی نهایی و ثبت سفارش"
            title="تسویه سفارش"
            lead="انتخاب‌های شما با موتور قیمت‌گذاری در سرور بازمحاسبه می‌شود؛ پس از ثبت سفارش وارد مرحله پرداخت می‌شوید."
        />

        <div class="kpa-page-wrap pb-16">
            <x-public.ui.breadcrumb :items="[
                ['label' => 'صفحه اصلی', 'url' => route('home')],
                ['label' => 'تسویه سفارش'],
            ]" />

            <livewire:public.checkout-form />
        </div>
    </div>
@endsection