@extends('layouts.public')

@section('title_suffix', ' - پیکربندی ترکیبی قیمت')

@section('content')
    <div class="kpa-page">
        <x-public.ui.page-hero
            eyebrow="پیش‌فاکتور ترکیبی"
            title="پیکربندی قیمت نرم‌افزار و دریافت پیش‌فاکتور آنلاین"
            lead="نرم‌افزار، بسته‌ها، سیستم‌ها و ویژگی‌های اختیاری مورد نیاز خود را انتخاب کنید و قیمت را به‌صورت لحظه‌ای مشاهده کنید."
        >
            <x-public.ui.btn href="#kpa-calculator" variant="primary">شروع پیکربندی</x-public.ui.btn>
            <x-public.ui.btn :href="route('pricing')" variant="ghost">بازگشت به کاتالوگ محصولات</x-public.ui.btn>
        </x-public.ui.page-hero>

        <div class="kpa-page-wrap kpa-page-section pt-0 pb-16">
            <x-public.ui.breadcrumb :items="[
                ['label' => 'خانه', 'url' => route('home')],
                ['label' => 'محصولات نرم‌افزاری', 'url' => route('pricing')],
                ['label' => 'پیکربندی ترکیبی'],
            ]" />

            <div id="kpa-calculator">
                <livewire:public.pricing-configurator />
            </div>
        </div>
    </div>
@endsection
