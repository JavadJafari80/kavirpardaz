@extends('layouts.public')

@section('title_suffix', '')

@php
    $tel = $contactPhoneTel ?? '';
    $practices = [
        [
            'id' => 'software',
            'icon' => 'fas fa-laptop-code',
            'title' => 'نرم‌افزارهای مالی و راهکارهای سازمانی',
            'lead' => 'نمایندگی و خدمات سپیدار، دشت و راهکاران ابری؛ از لایسنس تا پشتیبانی.',
            'items' => [
                'نمایندگی سپیدار همکاران سیستم',
                'نمایندگی دشت همکاران سیستم',
                'ارائه خدمات راهکاران ابری',
                'فروش لایسنس، نصب و راه‌اندازی',
                'انتقال اطلاعات و بروزرسانی',
                'پشتیبانی نرم‌افزاری',
            ],
        ],
        [
            'id' => 'accounting',
            'icon' => 'fas fa-calculator',
            'title' => 'حسابداری و مدیریت مالی',
            'lead' => 'اجرای امور حسابداری، گزارشگری مالی و مشاوره مدیر مالی برای واحدهای سازمانی.',
            'items' => [
                'حسابداری مالی، صنعتی، بازرگانی و خدماتی',
                'تهیه صورت‌های مالی و تراز آزمایشی',
                'اصلاح حساب‌ها و تهیه اسناد',
                'راه‌اندازی واحد مالی',
                'طراحی کدینگ و کنترل‌های داخلی',
                'بودجه‌بندی و تحلیل سودآوری',
                'خدمات مشاوره مدیر مالی (CFO)',
            ],
        ],
        [
            'id' => 'tax',
            'icon' => 'fas fa-file-invoice-dollar',
            'title' => 'مالیات، بیمه و حقوق و دستمزد',
            'lead' => 'تکالیف مالیاتی، بیمه و حقوق؛ از سامانه مودیان تا مشاوره قانون کار.',
            'items' => [
                'سامانه مودیان و صورتحساب الکترونیکی',
                'اظهارنامه عملکرد و ارزش افزوده',
                'معاملات فصلی',
                'رفع مغایرت‌های مالیاتی',
                'تهیه لیست بیمه و مالیات حقوق',
                'محاسبه مزایا، سنوات و عیدی',
                'مشاوره قانون کار و تأمین اجتماعی',
            ],
        ],
        [
            'id' => 'deploy',
            'icon' => 'fas fa-project-diagram',
            'title' => 'استقرار و بهینه‌سازی فرآیندهای مالی',
            'lead' => 'طراحی گردش کار مالی، انبار و بهای تمام‌شده متناسب با عملیات واقعی مجموعه.',
            'items' => [
                'استقرار سپیدار، دشت و راهکاران ابری',
                'طراحی فرآیندهای مالی',
                'طراحی گردش اسناد و فرم‌ها',
                'طراحی فرآیند خرید، فروش و انبار',
                'انبارگردانی و کنترل موجودی',
                'طراحی و تحلیل بهای تمام‌شده',
                'حسابداری صنعتی و مراکز هزینه',
            ],
        ],
        [
            'id' => 'training',
            'icon' => 'fas fa-chalkboard-user',
            'title' => 'آموزش، اکسل و اتوماسیون',
            'lead' => 'آموزش کاربردی نرم‌افزار، مالیات و ابزارهای گزارش‌گیری برای تیم مالی.',
            'items' => [
                'آموزش سپیدار، دشت و راهکاران',
                'آموزش حسابداری و مالیات',
                'آموزش سامانه مودیان',
                'آموزش اکسل مالی',
                'طراحی فایل‌های حرفه‌ای اکسل',
                'داشبوردهای مدیریتی',
                'اتوماسیون گزارش‌های مالی',
            ],
        ],
        [
            'id' => 'consulting',
            'icon' => 'fas fa-handshake',
            'title' => 'مشاوره کسب‌وکار و خدمات سازمانی',
            'lead' => 'مشاوره ساختار مالی، انتخاب نرم‌افزار و بهبود عملکرد واحدهای تولیدی و بازرگانی.',
            'items' => [
                'طراحی ساختار مالی و اداری',
                'بهینه‌سازی عملکرد واحد مالی',
                'مشاوره خرید نرم‌افزار',
                'مشاوره راه‌اندازی و توسعه کسب‌وکار',
                'کنترل تولید و موجودی',
                'تحلیل بهای تمام‌شده',
                'مشاوره شرکت‌های تولیدی و بازرگانی',
            ],
        ],
    ];

    $advantages = [
        ['icon' => 'fas fa-layer-group', 'title' => 'خدمات نرم‌افزاری و مالی در کنار یکدیگر', 'body' => 'نرم‌افزار، استقرار و امور مالی در یک مسیر هماهنگ پیش می‌روند.'],
        ['icon' => 'fas fa-industry', 'title' => 'شناخت نیازهای شرکت‌های تولیدی و بازرگانی', 'body' => 'فرآیند خرید، فروش، انبار و بها بر اساس عملیات واقعی مجموعه طراحی می‌شود.'],
        ['icon' => 'fas fa-screwdriver-wrench', 'title' => 'استقرار و پشتیبانی', 'body' => 'راه‌اندازی آنلاین یا حضوری و همراهی پس از استقرار برای بهره‌برداری پایدار.'],
        ['icon' => 'fas fa-briefcase', 'title' => 'تجربه اجرای پروژه‌های مالی و حسابداری', 'body' => 'اجرای پروژه‌های حسابداری و مالی برای شرکت‌ها و مجموعه‌های سازمانی.'],
        ['icon' => 'fas fa-graduation-cap', 'title' => 'آموزش و انتقال دانش به مشتریان', 'body' => 'کاربران نرم‌افزار و تیم مالی، متناسب با فرآیند واقعی کار آموزش می‌بینند.'],
        ['icon' => 'fas fa-sliders', 'title' => 'راهکار متناسب با نیاز هر کسب‌وکار', 'body' => 'انتخاب نرم‌افزار و دامنه خدمات پس از نیازسنجی انجام می‌شود.'],
    ];
@endphp

@push('styles')
    @vite(['resources/css/public/about.css'])
@endpush

@push('scripts')
    @vite(['resources/js/public/about-partners-marquee.js'])
@endpush

@section('content')
<div class="kab">
    <section class="kab-hero" aria-label="معرفی">
        <div class="kab-hero__blobs" aria-hidden="true">
            <svg class="kab-hero__blob kab-hero__blob--tl" viewBox="0 0 600 600">
                <path d="M446.5,332.5Q416,415,335.5,453.5Q255,492,174.5,451Q94,410,77,322.5Q60,235,112,160.5Q164,86,253.5,79Q343,72,410,136Q477,200,446.5,332.5Z" fill="#076E57" fill-opacity="0.08"/>
            </svg>
            <svg class="kab-hero__blob kab-hero__blob--br" viewBox="0 0 600 600">
                <path d="M465,342Q432,434,341.5,468.5Q251,503,167,454Q83,405,69.5,310Q56,215,121,144.5Q186,74,280,79.5Q374,85,436,167.5Q498,250,465,342Z" fill="#93B029" fill-opacity="0.14"/>
            </svg>
        </div>

        <div class="kab-wrap kab-hero__grid">
            <div class="kab-hero__copy">
                <span class="kab-pill">
                    <span class="kab-pill__dot" aria-hidden="true"></span>
                    راهکارهای مالی، حسابداری و نرم‌افزار سازمانی
                </span>

                <h1 class="kab-hero__title">شرکت کویر پرداز ارگ</h1>

                <p class="kab-hero__lead">در کویر پرداز ارگ، با تلفیق دانش مالی، تجربه حسابداری و فناوری، به کسب‌وکارها کمک می‌کنیم فرآیندهای مالی و مدیریتی خود را هوشمندتر، دقیق‌تر و کارآمدتر مدیریت کنند.</p>

                <ul class="kab-hero__audience">
                    <li>تولیدی</li>
                    <li>بازرگانی</li>
                    <li>خدماتی</li>
                </ul>

                <div class="kab-hero__actions">
                    <a href="{{ route('consultation.booking') }}" class="kab-btn kab-btn--dark">درخواست مشاوره</a>
                    <a href="#about-practices" class="kab-btn kab-btn--outline-gold">حوزه‌های فعالیت</a>
                </div>
            </div>

            <div class="kab-hero__media">
                <div class="kab-board" aria-hidden="true">
                    <p class="kab-board__caption">جریان کار مالی سازمان</p>
                    <div class="kab-board__stage">
                        <span class="kab-board__node kab-board__node--n">دفترکل و اسناد</span>
                        <span class="kab-board__node kab-board__node--e">سامانه مودیان</span>
                        <span class="kab-board__node kab-board__node--s">انبار و بهای تمام‌شده</span>
                        <span class="kab-board__node kab-board__node--w">حقوق و دستمزد</span>
                        <strong class="kab-board__core">مدیریت<br>مالی</strong>
                    </div>
                    <div class="kab-board__meta">
                        <span>نرم‌افزار سازمانی</span>
                        <span>استقرار فرآیند</span>
                        <span>مشاوره مالی</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="kab-wrap kab-crumb">
        <x-public.ui.breadcrumb :items="[
            ['label' => 'صفحه اصلی', 'url' => route('home')],
            ['label' => 'درباره ما'],
        ]" />
    </div>

    <section class="kab-section" id="about-intro">
        <div class="kab-wrap kab-intro">
            <div>
                <h2>فراتر از فروش نرم‌افزار حسابداری</h2>
                <p>کویر پرداز ارگ در حوزه نرم‌افزارهای مالی، حسابداری، مدیریت مالی، خدمات مالیاتی، استقرار سیستم‌های مالی و مشاوره سازمانی فعالیت می‌کند. همکاری با مجموعه‌های تولیدی، بازرگانی و خدماتی از نیازسنجی آغاز می‌شود و تا استقرار، آموزش و پشتیبانی ادامه دارد.</p>
            </div>
            <ol class="kab-intro__path">
                <li>
                    <strong>نیازسنجی</strong>
                    <span>شناخت فعالیت، حجم عملیات و وضعیت فعلی واحد مالی</span>
                </li>
                <li>
                    <strong>طراحی راهکار</strong>
                    <span>انتخاب نرم‌افزار و دامنه خدمات مالی متناسب با همان نیاز</span>
                </li>
                <li>
                    <strong>استقرار و آموزش</strong>
                    <span>راه‌اندازی سیستم، استانداردسازی فرآیند و آموزش کاربران</span>
                </li>
            </ol>
        </div>
    </section>

    <section class="kab-section kab-section--soft" id="about-practices" aria-labelledby="about-practices-title">
        <div class="kab-wrap">
            <header class="kab-section-head">
                <h2 id="about-practices-title">حوزه‌های تخصصی فعالیت</h2>
                <p>شش گروه اصلی خدمات را انتخاب کنید تا جزئیات هر حوزه نمایش داده شود.</p>
            </header>

            <div class="kab-practice" data-kab-practice>
                <div class="kab-practice__nav" role="tablist" aria-label="گروه‌های تخصصی">
                    @foreach ($practices as $index => $practice)
                        <button
                            type="button"
                            class="kab-practice__tab {{ $index === 0 ? 'is-active' : '' }}"
                            role="tab"
                            id="practice-tab-{{ $practice['id'] }}"
                            aria-controls="practice-panel-{{ $practice['id'] }}"
                            aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                            data-kab-practice-tab="{{ $practice['id'] }}"
                        >
                            <i class="{{ $practice['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $practice['title'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="kab-practice__panels">
                    @foreach ($practices as $index => $practice)
                        <article
                            class="kab-practice__panel {{ $index === 0 ? 'is-active' : '' }}"
                            role="tabpanel"
                            id="practice-panel-{{ $practice['id'] }}"
                            aria-labelledby="practice-tab-{{ $practice['id'] }}"
                            data-kab-practice-panel="{{ $practice['id'] }}"
                            @if ($index !== 0) hidden @endif
                        >
                            <header>
                                <span class="kab-practice__icon" aria-hidden="true"><i class="{{ $practice['icon'] }}"></i></span>
                                <div>
                                    <h3>{{ $practice['title'] }}</h3>
                                    <p>{{ $practice['lead'] }}</p>
                                </div>
                            </header>
                            <ul>
                                @foreach ($practice['items'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </article>
                    @endforeach
                </div>

                <div class="kab-practice__accordion">
                    @foreach ($practices as $index => $practice)
                        <details class="kab-practice__acc" @if ($index === 0) open @endif>
                            <summary>
                                <i class="{{ $practice['icon'] }}" aria-hidden="true"></i>
                                <span>{{ $practice['title'] }}</span>
                            </summary>
                            <p>{{ $practice['lead'] }}</p>
                            <ul>
                                @foreach ($practice['items'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="kab-section kab-trust" id="about-experience" aria-labelledby="about-experience-title">
        <div class="kab-wrap kab-trust__grid">
            <div class="kab-trust__copy">
                <h2 id="about-experience-title">تجربه اجرایی و پروژه‌ها</h2>
                <p class="kab-trust__quote">اعتماد کسب‌وکارها، حاصل تعهد، تخصص و کیفیت خدمات ماست.</p>
                <p>کویر پرداز ارگ پروژه‌های حسابداری و مالی را برای شرکت‌ها و مجموعه‌های بزرگ اجرا کرده است؛ از جمله همکاری با تعاونی مصرف کویر تایر. این تجربه در استقرار سیستم، نظم اسناد و همراهی واحد مالی مجموعه‌های سازمانی شکل گرفته است.</p>
            </div>
            <aside class="kab-trust__card">
                @if ($kavirTireLogo)
                    <img src="{{ $kavirTireLogo }}" alt="لوگوی کویر تایر" width="180" height="72">
                @endif
                <strong>تعاونی مصرف کویر تایر</strong>
                <span>پروژه حسابداری و مالی</span>
            </aside>
        </div>

        @if ($settings->show_partners && $partners->isNotEmpty())
            <div class="kab-trust__partners" id="about-partners">
                <div class="kab-wrap">
                    <header class="kab-section-head">
                        <span class="kab-eyebrow">شبکه همکاری</span>
                        <h3 id="about-partners-title">{{ $settings->partners_title ?: 'محصولات و همکاری‌ها' }}</h3>
                        <p>{{ $settings->partners_subtitle ?: 'نمایندگی رسمی محصولات همکاران سیستم؛ سپیدار، دشت و راهکاران ابری' }}</p>
                    </header>
                </div>
                <div class="kab-partners" data-partners-marquee>
                    <div class="kab-partners__track">
                        @foreach ([false, true] as $isClone)
                            <div class="kab-partners__group" @if ($isClone) aria-hidden="true" @endif>
                                @foreach ($partners as $partner)
                                    @php
                                        $tag = $partner->website_url ? 'a' : 'article';
                                        $logo = $partner->logoUrl();
                                    @endphp
                                    <{{ $tag }}
                                        @if ($partner->website_url) href="{{ $partner->website_url }}" target="_blank" rel="noopener noreferrer" tabindex="{{ $isClone ? '-1' : '0' }}" @endif
                                        class="kab-partners__card"
                                        data-tone="{{ $partner->tone() }}"
                                        @unless ($isClone) data-partner-item @endunless
                                    >
                                        <span class="kab-partners__glow" aria-hidden="true"></span>
                                        <span class="kab-partners__logo">
                                            @if ($logo)
                                                <img src="{{ $logo }}" alt="{{ $isClone ? '' : 'لوگوی '.$partner->name }}" loading="eager" width="96" height="96">
                                            @else
                                                <span class="kab-partners__fallback">{{ mb_substr($partner->name, 0, 1) }}</span>
                                            @endif
                                        </span>
                                        <span class="kab-partners__copy">
                                            <strong>{{ $partner->name }}</strong>
                                            @if ($partner->description)
                                                <span>{{ $partner->description }}</span>
                                            @endif
                                        </span>
                                        @if ($partner->website_url)
                                            <span class="kab-partners__link" aria-hidden="true"><i class="fas fa-arrow-left"></i></span>
                                        @endif
                                    </{{ $tag }}>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </section>

    <section class="kab-section kab-section--soft" id="about-software" aria-labelledby="about-software-title">
        <div class="kab-wrap">
            <header class="kab-section-head">
                <h2 id="about-software-title">نرم‌افزارها و راهکارهای تخصصی</h2>
                <p>سپیدار، دشت و راهکاران ابری؛ هر کدام برای مقیاس و نوع عملیات متفاوتی از کسب‌وکار.</p>
            </header>

            <div class="kab-soft">
                @foreach ($software as $item)
                    <a href="{{ $item['url'] }}" class="kab-soft__card kab-soft__card--{{ $item['key'] }}">
                        <span class="kab-soft__logo">
                            <img src="{{ $item['logo'] }}" alt="" width="72" height="72">
                        </span>
                        <span class="kab-soft__kicker">{{ $item['kicker'] }}</span>
                        <strong>{{ $item['name'] }}</strong>
                        <span class="kab-soft__lead">{{ $item['lead'] }}</span>
                        <span class="kab-soft__points">
                            @foreach ($item['points'] as $point)
                                <span>{{ $point }}</span>
                            @endforeach
                        </span>
                        <span class="kab-soft__more">مشاهده صفحه {{ $item['name'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="kab-section" id="about-advantages" aria-labelledby="about-advantages-title">
        <div class="kab-wrap">
            <header class="kab-section-head">
                <h2 id="about-advantages-title">مزیت‌های همکاری با کویر پرداز ارگ</h2>
            </header>
            <div class="kab-adv">
                @foreach ($advantages as $advantage)
                    <article>
                        <span aria-hidden="true"><i class="{{ $advantage['icon'] }}"></i></span>
                        <div>
                            <h3>{{ $advantage['title'] }}</h3>
                            <p>{{ $advantage['body'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    @if ($settings->show_org_chart && $chartRoots->isNotEmpty())
        <section class="kab-section kab-section--soft" id="about-team">
            <div class="kab-wrap">
                <header class="kab-section-head">
                    <h2>{{ $settings->org_chart_title ?: 'چارت سازمانی' }}</h2>
                    <p>افرادی که استقرار، آموزش و پشتیبانی شما را جلو می‌برند</p>
                </header>
                <div class="kab-org">
                    @foreach ($chartRoots as $root)
                        @include('public.partials.about-org-node', ['member' => $root])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="kab-section kab-cta-wrap">
        <div class="kab-wrap">
            <div class="kab-cta">
                <svg class="kab-cta__waves" viewBox="0 0 1200 320" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0 190C240 130 480 260 760 200C980 155 1100 180 1200 165V320H0V190Z" fill="#076E57"/>
                    <path d="M0 245C300 210 540 295 860 245C1040 218 1130 230 1200 220V320H0V245Z" fill="#93B029" fill-opacity="0.45"/>
                </svg>
                <div class="kab-cta__inner">
                    <div class="kab-cta__copy">
                        <h2>برای مدیریت بهتر کسب‌وکارتان، در کنار شما هستیم.</h2>
                        <p>برای مشاوره نرم‌افزاری، استقرار سیستم مالی یا خدمات حسابداری و مالیاتی با کارشناسان کویر پرداز ارگ در ارتباط باشید.</p>
                    </div>
                    <div class="kab-cta__actions">
                        <a href="{{ route('consultation.booking') }}" class="kab-btn kab-btn--gold">درخواست مشاوره</a>
                        @if ($tel !== '')
                            <a href="tel:{{ $tel }}" class="kab-btn kab-btn--ghost">تماس با کارشناسان</a>
                        @else
                            <a href="{{ route('contact') }}" class="kab-btn kab-btn--ghost">تماس با کارشناسان</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    (function () {
        var root = document.querySelector('[data-kab-practice]');
        if (!root) return;

        var tabs = Array.from(root.querySelectorAll('[data-kab-practice-tab]'));
        var panels = Array.from(root.querySelectorAll('[data-kab-practice-panel]'));

        function activate(id) {
            tabs.forEach(function (tab) {
                var active = tab.getAttribute('data-kab-practice-tab') === id;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            panels.forEach(function (panel) {
                var active = panel.getAttribute('data-kab-practice-panel') === id;
                panel.classList.toggle('is-active', active);
                panel.hidden = !active;
            });
        }

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                activate(tab.getAttribute('data-kab-practice-tab'));
            });
        });
    })();
</script>
@endsection
