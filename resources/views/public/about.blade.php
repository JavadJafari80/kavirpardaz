@extends('layouts.public')

@section('title_suffix', ' - درباره ما')

@section('content')

    <div class="kpa-container kpa-section">
        <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">خانه</a>
            <span class="sep">/</span>
            <span class="current">درباره ما</span>
        </nav>

        <section class="kpa-hero">
            <span class="kpa-hero-badge"><i class="fas fa-building"></i> درباره شرکت</span>
            <h1>شرکت کویر پرداز ارگ</h1>
            <p>ارائه‌دهنده راه‌حل‌های حسابداری پیشرفته، قابل‌اعتماد و اقتصادی برای سازمان‌ها و کسب‌وکارها در ابعاد مختلف</p>
        </section>

        <div class="grid lg:grid-cols-5 gap-6 mb-10">
            <div class="lg:col-span-3 kpa-card kpa-card--pad">
                <h2 class="kpa-title text-lg mb-4 flex items-center gap-2">
                    <span class="w-9 h-9 rounded-lg flex items-center justify-center" style="background: var(--kpa-green-soft); color: var(--kpa-green);"><i class="fas fa-info text-sm"></i></span>
                    معرفی شرکت
                </h2>
                <p class="text-[0.9rem] leading-8" style="color: var(--kpa-muted); text-align: justify;">
                    {{ $companyInfo['description'] }}
                </p>
            </div>

            <div class="lg:col-span-2 flex flex-col gap-6">
                <div class="kpa-card kpa-card--pad">
                    <h3 class="kpa-title text-base mb-3 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: var(--kpa-gold-soft); color: var(--kpa-gold-deep);"><i class="fas fa-bullseye text-xs"></i></span>
                        مأموریت ما
                    </h3>
                    <p class="text-[0.86rem] leading-7" style="color: var(--kpa-muted);">{{ $companyInfo['mission'] }}</p>
                </div>
                <div class="kpa-card kpa-card--pad">
                    <h3 class="kpa-title text-base mb-3 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: var(--kpa-gold-soft); color: var(--kpa-gold-deep);"><i class="fas fa-eye text-xs"></i></span>
                        چشم‌انداز ما
                    </h3>
                    <p class="text-[0.86rem] leading-7" style="color: var(--kpa-muted);">{{ $companyInfo['vision'] }}</p>
                </div>
            </div>
        </div>

        <div class="kpa-heading kpa-heading--start">
            <span class="eyebrow"><i class="fas fa-gem text-[0.6rem]"></i> ارزش‌های ما</span>
            <h2>اصولی که به آن پایبندیم</h2>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-14">
            @foreach($companyInfo['values'] as $value)
                <div class="kpa-feature items-center text-center">
                    <span class="kpa-feature-icon mx-auto"><i class="fas fa-gem"></i></span>
                    <h3 class="mx-auto">{{ $value }}</h3>
                </div>
            @endforeach
        </div>

        <div class="kpa-heading kpa-heading--start">
            <span class="eyebrow"><i class="fas fa-users text-[0.6rem]"></i> تیم ما</span>
            <h2>تیم متخصص و باتجربه</h2>
            <p>تیمی از متخصصان حسابداری و نرم‌افزار که پیاده‌سازی و پشتیبانی سامانه شما را بر عهده دارند</p>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($teamMembers as $member)
                <div class="kpa-card kpa-card--hover overflow-hidden text-center">
                    <div class="h-36 flex items-center justify-center" style="background: var(--kpa-green-fog);">
                        <span class="w-16 h-16 rounded-full flex items-center justify-center" style="background: var(--kpa-green-soft); border: 1px solid #C4D9CE; color: var(--kpa-green); font-size: 1.6rem;">
                            <i class="fas fa-user"></i>
                        </span>
                    </div>
                    <div class="p-5">
                        <h4 class="font-extrabold text-[0.95rem] mb-1" style="color: var(--kpa-text);">{{ $member['name'] }}</h4>
                        <p class="text-xs font-bold mb-2" style="color: var(--kpa-gold-deep);">{{ $member['role'] }}</p>
                        <p class="text-xs leading-6" style="color: var(--kpa-muted);">{{ $member['bio'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

@endsection
