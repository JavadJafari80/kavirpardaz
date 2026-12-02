@extends('layouts.public')

@section('title_suffix', ' - خدمات و پشتیبانی')

@section('content')
<div class="kpa-page">
    <x-public.ui.page-hero
        eyebrow="خدمات و پشتیبانی"
        title="هر مرحله از راه‌اندازی، با تیم متخصص ما"
        lead="مشاوره، نصب و پیکربندی، آموزش کاربران و پشتیبانی مستمر — برای راه‌اندازی، بهبود و توسعه سامانه حسابداری شما"
    />

    <div class="kpa-page-wrap pb-16">
        <x-public.ui.breadcrumb :items="[
            ['label' => 'خانه', 'url' => route('home')],
            ['label' => 'خدمات و پشتیبانی'],
        ]" />

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-14">
            @foreach($services as $service)
                <article class="kpa-ui-card kpa-ui-card--hover p-6">
                    <span class="inline-flex w-11 h-11 items-center justify-center rounded-xl bg-brand-primary/10 text-brand-primary text-lg mb-4">
                        <i class="{{ $service['icon'] }}" aria-hidden="true"></i>
                    </span>
                    <h3 class="text-base font-extrabold text-brand-dark mb-2">{{ $service['title'] }}</h3>
                    <p class="text-xs text-brand-muted leading-relaxed mb-4">{{ $service['description'] }}</p>
                    <ul class="space-y-2 text-xs text-brand-text">
                        @foreach($service['features'] as $feature)
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check-circle text-brand-primary mt-0.5" aria-hidden="true"></i>
                                <span>{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>

        <x-public.ui.section-heading
            eyebrow="روند همکاری"
            title="مسیر راه‌اندازی سامانه شما"
        />

        <div class="grid sm:grid-cols-2 gap-4 mb-14">
            @foreach ([
                ['۱', 'مشاوره و تحلیل نیاز', 'بررسی دقیق نیازهای سازمان و پیشنهاد سیستم حسابداری متناسب با ابعاد و ساختار شما.'],
                ['۲', 'نصب و پیکربندی', 'راه‌اندازی نرم‌افزار، تنظیم چارت حسابداری و تعریف کاربران و سطح دسترسی‌ها.'],
                ['۳', 'آموزش کاربران', 'دوره‌های آموزشی برای کاربران نهایی و مدیران سیستم به‌منظور بهره‌برداری بهینه.'],
                ['۴', 'پشتیبانی مستمر', 'پشتیبانی فنی در روزهای کاری برای پاسخ سریع به هرگونه مشکل یا پرسش شما.'],
            ] as $step)
                <div class="kpa-ui-card p-5 flex items-start gap-4">
                    <span class="shrink-0 w-9 h-9 rounded-lg bg-brand-dark text-brand-goldLight text-sm font-black grid place-items-center">{{ $step[0] }}</span>
                    <div>
                        <h4 class="text-sm font-extrabold text-brand-dark mb-1">{{ $step[1] }}</h4>
                        <p class="text-xs text-brand-muted leading-relaxed m-0">{{ $step[2] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="kpa-ui-cta">
            <h2>آماده برای شروع هستید؟</h2>
            <p>برای دریافت مشاوره تخصصی و استعلام قیمت سفارشی، با ما در ارتباط باشید.</p>
            <div class="kpa-ui-cta__actions">
                <x-public.ui.btn href="{{ route('pricing') }}" variant="gold" size="lg">
                    <i class="fas fa-cubes"></i> انتخاب راهکار نرم‌افزاری
                </x-public.ui.btn>
                <x-public.ui.btn href="{{ route('consultation.booking') }}" variant="outline" size="lg" class="!bg-white/10 !text-white !border-white/35 hover:!bg-white hover:!text-brand-dark">
                    <i class="fas fa-headset"></i> مشاوره رایگان
                </x-public.ui.btn>
            </div>
        </div>
    </div>
</div>
@endsection
