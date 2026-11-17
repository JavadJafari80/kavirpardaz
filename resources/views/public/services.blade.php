@extends('layouts.public')

@section('title_suffix', ' - خدمات و پشتیبانی')

@section('content')

    <div class="kpa-container kpa-section">
        <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">خانه</a>
            <span class="sep">/</span>
            <span class="current">خدمات و پشتیبانی</span>
        </nav>

        <section class="kpa-hero">
            <span class="kpa-hero-badge"><i class="fas fa-headset"></i> خدمات و پشتیبانی</span>
            <h1>هر مرحله از راه‌اندازی، با تیم متخصص ما</h1>
            <p>مشاوره، نصب و پیکربندی، آموزش کاربران و پشتیبانی مستمر — برای راه‌اندازی، بهبود و توسعه سامانه حسابداری شما</p>
        </section>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-14">
            @foreach($services as $service)
                <article class="kpa-feature">
                    <span class="kpa-feature-icon"><i class="{{ $service['icon'] }}"></i></span>
                    <h3>{{ $service['title'] }}</h3>
                    <p>{{ $service['description'] }}</p>
                    <ul class="kpa-feature-list">
                        @foreach($service['features'] as $feature)
                            <li><i class="fas fa-check"></i> {{ $feature }}</li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>

        <div class="kpa-heading kpa-heading--start">
            <span class="eyebrow"><i class="fas fa-route text-[0.6rem]"></i> روند همکاری</span>
            <h2>مسیر راه‌اندازی سامانه شما</h2>
        </div>

        <div class="kpa-steps mb-14">
            <div class="kpa-step">
                <span class="num">۱</span>
                <div>
                    <h4>مشاوره و تحلیل نیاز</h4>
                    <p>بررسی دقیق نیازهای سازمان و پیشنهاد سیستم حسابداری متناسب با ابعاد و ساختار شما.</p>
                </div>
            </div>
            <div class="kpa-step">
                <span class="num">۲</span>
                <div>
                    <h4>نصب و پیکربندی</h4>
                    <p>راه‌اندازی نرم‌افزار، تنظیم چارت حسابداری و تعریف کاربران و سطح دسترسی‌ها.</p>
                </div>
            </div>
            <div class="kpa-step">
                <span class="num">۳</span>
                <div>
                    <h4>آموزش کاربران</h4>
                    <p>دوره‌های آموزشی برای کاربران نهایی و مدیران سیستم به‌منظور بهره‌برداری بهینه.</p>
                </div>
            </div>
            <div class="kpa-step">
                <span class="num">۴</span>
                <div>
                    <h4>پشتیبانی مستمر</h4>
                    <p>پشتیبانی فنی در روزهای کاری برای پاسخ سریع به هرگونه مشکل یا پرسش شما.</p>
                </div>
            </div>
        </div>

        <div class="kpa-cta">
            <h2>آماده برای شروع هستید؟</h2>
            <p>برای دریافت دموی رایگان و استعلام قیمت سفارشی، با ما در ارتباط باشید.</p>
            <div class="kpa-cta-actions">
                <a href="{{ route('pricing') }}" class="kpa-btn kpa-btn--gold kpa-btn--lg">
                    <i class="fas fa-calculator"></i> محاسبه قیمت
                </a>
                <a href="{{ route('contact') }}" class="kpa-btn kpa-btn--lg kpa-hero-outline">
                    <i class="fas fa-phone"></i> مشاوره رایگان
                </a>
            </div>
        </div>
    </div>

    <style>
        .kpa-hero-outline {
            background: rgb(255 255 255 / 0.08);
            border-color: rgb(255 255 255 / 0.45);
            color: #FFFFFF;
        }

        .kpa-hero-outline:hover {
            background: #FFFFFF;
            border-color: #FFFFFF;
            color: var(--kpa-green-dark);
        }
    </style>
@endsection
