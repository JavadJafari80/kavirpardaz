@extends('layouts.public')

@section('title_suffix', '| رزرو جلسه مشاوره تخصصی')

@section('content')
<section style="background:#F7F8F5; padding:34px 0 60px;">
    <div class="kpa-container" style="max-width: 900px;">
        <div style="margin-bottom:26px;">
            <span style="display:inline-flex;align-items:center;gap:7px;font-size:11px;color:#758078;background:#fff;border:1px solid #E6EBE7;border-radius:99px;padding:4px 13px;">
                <i class="fas fa-calendar-check" style="color:#C8A24A;"></i>
                رزرو آنلاین وقت مشاوره
            </span>
            <h1 style="font-size:24px;font-weight:800;color:#202923;margin:12px 0 8px;">رزرو جلسه مشاوره تخصصی</h1>
            <p style="font-size:13px;color:#758078;line-height:2;margin:0;">
                برای انتخاب نرم‌افزار مناسب، راه‌اندازی سیستم حسابداری یا دریافت مشاوره تخصصی، زمان جلسه خود را انتخاب کنید.
                پس از ثبت درخواست، جلسه با تأیید پرداخت قطعی می‌شود.
            </p>
        </div>

        <livewire:public.consultation-booking />
    </div>
</section>
@endsection
