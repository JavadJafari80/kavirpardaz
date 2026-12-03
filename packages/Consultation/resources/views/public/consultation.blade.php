@extends('layouts.public')

@section('title_suffix', '| رزرو جلسه مشاوره تخصصی')

@section('content')
<div class="kpa-page">
    <x-public.ui.page-hero
        eyebrow="رزرو آنلاین وقت مشاوره"
        title="رزرو جلسه مشاوره تخصصی"
        lead="برای انتخاب نرم‌افزار مناسب، راه‌اندازی سیستم حسابداری یا دریافت مشاوره تخصصی، زمان جلسه خود را انتخاب کنید. پس از ثبت درخواست، جلسه با تأیید پرداخت قطعی می‌شود."
    />

    <div class="kpa-page-wrap pb-16" style="max-width: 900px;">
        <x-public.ui.breadcrumb :items="[
            ['label' => 'خانه', 'url' => route('home')],
            ['label' => 'رزرو مشاوره'],
        ]" />

        <div class="kpa-ui-card p-4 sm:p-6">
            <livewire:public.consultation-booking />
        </div>
    </div>
</div>
@endsection
