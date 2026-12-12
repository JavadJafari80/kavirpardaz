@extends('layouts.public')

@section('title_suffix', '')

@php
    $heroBtnUrl = $settings->hero_button_url ?: '#about-mission';
    if ($heroBtnUrl && ! str_starts_with($heroBtnUrl, 'http') && ! str_starts_with($heroBtnUrl, '/') && ! str_starts_with($heroBtnUrl, '#')) {
        $heroBtnUrl = '/'.ltrim($heroBtnUrl, '/');
    }
    $ctaUrl = $settings->cta_button_url ?: route('contact');
    if ($ctaUrl && ! str_starts_with($ctaUrl, 'http') && ! str_starts_with($ctaUrl, '/')) {
        $ctaUrl = '/'.ltrim($ctaUrl, '/');
    }
    $ctaImage = $settings->cta_image
        ? asset('storage/'.ltrim($settings->cta_image, '/'))
        : null;
    $heroImage = $settings->introImageUrl() ?: asset('img/home/about.png');
    $heroTitle = $settings->hero_title ?: 'درباره کویر پرداز ارگ';
@endphp

@push('styles')
    @vite(['resources/css/public/about.css'])
@endpush

@push('scripts')
    @vite(['resources/js/public/about-partners-marquee.js'])
@endpush

@section('content')
<div class="kab">
    {{-- Hero — light composition like homepage --}}
    <section class="kab-hero" aria-label="معرفی">
        <div class="kab-hero__blobs" aria-hidden="true">
            <svg class="kab-hero__blob kab-hero__blob--tl" viewBox="0 0 600 600">
                <path d="M446.5,332.5Q416,415,335.5,453.5Q255,492,174.5,451Q94,410,77,322.5Q60,235,112,160.5Q164,86,253.5,79Q343,72,410,136Q477,200,446.5,332.5Z" fill="#076E57" fill-opacity="0.08"/>
            </svg>
            <svg class="kab-hero__blob kab-hero__blob--br" viewBox="0 0 600 600">
                <path d="M465,342Q432,434,341.5,468.5Q251,503,167,454Q83,405,69.5,310Q56,215,121,144.5Q186,74,280,79.5Q374,85,436,167.5Q498,250,465,342Z" fill="#93B029" fill-opacity="0.14"/>
            </svg>
            <svg class="kab-hero__scatter" viewBox="0 0 200 200" fill="none">
                <circle cx="30" cy="40" r="4" fill="#93B029"/>
                <circle cx="150" cy="25" r="3" fill="#076E57"/>
                <polygon points="100,15 107,27 93,27" stroke="#93B029" stroke-width="1.5"/>
                <circle cx="55" cy="145" r="5" stroke="#93B029" stroke-width="1.5"/>
            </svg>
        </div>

        <div class="kab-wrap kab-hero__grid">
            <div class="kab-hero__copy">
                @if ($settings->hero_badge)
                    <span class="kab-pill">
                        <span class="kab-pill__dot" aria-hidden="true"></span>
                        {{ $settings->hero_badge }}
                    </span>
                @endif

                <h1 class="kab-hero__title">{{ $heroTitle }}</h1>

                @if ($settings->hero_subtitle)
                    <p class="kab-hero__lead">{{ $settings->hero_subtitle }}</p>
                @elseif ($settings->intro_body)
                    <p class="kab-hero__lead">{{ \Illuminate\Support\Str::limit(strip_tags($settings->intro_body), 200) }}</p>
                @endif

                <div class="kab-hero__actions">
                    @if ($settings->hero_button_label)
                        <a href="{{ $heroBtnUrl }}" class="kab-btn kab-btn--dark">
                            {{ $settings->hero_button_label }}
                            <i class="fas fa-arrow-left" aria-hidden="true"></i>
                        </a>
                    @endif
                    <a href="{{ route('consultation.booking') }}" class="kab-btn kab-btn--outline-gold">
                        <i class="fas fa-headset" aria-hidden="true"></i>
                        درخواست مشاوره
                    </a>
                </div>

                @if ($settings->show_stats && $stats->isNotEmpty())
                    <div class="kab-hero__trust">
                        @foreach ($stats->take(3) as $stat)
                            <div class="kab-hero__trust-item">
                                <span class="kab-hero__trust-icon" aria-hidden="true"><i class="{{ $stat->icon ?: 'fas fa-check' }}"></i></span>
                                <span>
                                    <strong>{{ $stat->value }}</strong>
                                    <small>{{ $stat->label }}</small>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="kab-hero__media">
                <div class="kab-hero__frame">
                    <img
                        src="{{ $heroImage }}"
                        alt="{{ $settings->intro_title ?: $heroTitle }}"
                        width="640"
                        height="520"
                        fetchpriority="high"
                    >
                </div>
            </div>
        </div>
    </section>

    {{-- Intro narrative --}}
    @if ($settings->intro_title || $settings->intro_body)
        <section class="kab-section" id="about-intro">
            <div class="kab-wrap kab-intro">
                <header class="kab-section-head">
                    <span class="kab-eyebrow"><i class="fas fa-building" aria-hidden="true"></i> معرفی شرکت</span>
                    <h2>{{ $settings->intro_title ?: 'داستان کویر پرداز ارگ' }}</h2>
                </header>
                @if ($settings->intro_body)
                    <div class="kab-intro__body">{{ $settings->intro_body }}</div>
                @endif
            </div>
        </section>
    @endif

    {{-- Mission / Vision --}}
    @if ($settings->mission || $settings->vision)
        <section class="kab-section kab-section--soft" id="about-mission">
            <div class="kab-wrap">
                <header class="kab-section-head kab-section-head--center">
                    <span class="kab-eyebrow"><i class="fas fa-compass" aria-hidden="true"></i> مسیر ما</span>
                    <h2>مأموریت و چشم‌انداز</h2>
                    <p>تعهد ما به استقرار درست، آموزش کاربردی و پشتیبانی مستمر</p>
                </header>
                <div class="kab-mv">
                    @if ($settings->mission)
                        <article class="kab-card kab-mv__card">
                            <span class="kab-card__icon" aria-hidden="true"><i class="fas fa-flag"></i></span>
                            <h3>مأموریت ما</h3>
                            <p>{{ $settings->mission }}</p>
                        </article>
                    @endif
                    @if ($settings->vision)
                        <article class="kab-card kab-mv__card">
                            <span class="kab-card__icon kab-card__icon--gold" aria-hidden="true"><i class="fas fa-bullseye"></i></span>
                            <h3>چشم‌انداز ما</h3>
                            <p>{{ $settings->vision }}</p>
                        </article>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- Values --}}
    @if ($settings->show_values && $values->isNotEmpty())
        <section class="kab-section">
            <div class="kab-wrap">
                <header class="kab-section-head kab-section-head--center">
                    <span class="kab-eyebrow"><i class="fas fa-gem" aria-hidden="true"></i> خدمات و اهداف</span>
                    <h2>{{ $settings->values_title ?: 'خدمات و اهداف کویر پرداز ارگ' }}</h2>
                </header>
                <div class="kab-values">
                    @foreach ($values as $value)
                        <article class="kab-card kab-values__card">
                            <span class="kab-card__icon" aria-hidden="true"><i class="{{ $value->icon ?: 'fas fa-star' }}"></i></span>
                            <h3>{{ $value->title }}</h3>
                            @if ($value->description)
                                <p>{{ $value->description }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Full stats band --}}
    @if ($settings->show_stats && $stats->isNotEmpty())
        <section class="kab-stats-band" aria-label="آمار و دستاوردها">
            <div class="kab-wrap kab-stats-band__grid">
                @foreach ($stats as $stat)
                    <div class="kab-stats-band__item">
                        <i class="{{ $stat->icon }}" aria-hidden="true"></i>
                        <strong>{{ $stat->value }}</strong>
                        <span>{{ $stat->label }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Partners --}}
    @if ($settings->show_partners && $partners->isNotEmpty())
        <section class="kab-section kab-section--partners" aria-labelledby="about-partners-title">
            <div class="kab-wrap">
                <header class="kab-section-head kab-section-head--center">
                    <span class="kab-eyebrow"><i class="fas fa-handshake" aria-hidden="true"></i> شبکه همکاری</span>
                    <h2 id="about-partners-title">{{ $settings->partners_title ?: 'محصولات و همکاری‌ها' }}</h2>
                    @if ($settings->partners_subtitle)
                        <p>{{ $settings->partners_subtitle }}</p>
                    @else
                        <p>نمایندگی رسمی محصولات همکاران سیستم؛ سپیدار، دشت و راهکاران ابری</p>
                    @endif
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
        </section>
    @endif

    {{-- Org chart --}}
    @if ($settings->show_org_chart && $chartRoots->isNotEmpty())
        <section class="kab-section kab-section--soft" id="about-team">
            <div class="kab-wrap">
                <header class="kab-section-head kab-section-head--center">
                    <span class="kab-eyebrow"><i class="fas fa-sitemap" aria-hidden="true"></i> تیم</span>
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

    {{-- Timeline --}}
    @if ($settings->show_timeline && $milestones->isNotEmpty())
        <section class="kab-section">
            <div class="kab-wrap">
                <header class="kab-section-head kab-section-head--center">
                    <span class="kab-eyebrow"><i class="fas fa-route" aria-hidden="true"></i> مسیر رشد</span>
                    <h2>{{ $settings->timeline_title ?: 'مسیر رشد ما' }}</h2>
                </header>
                <ol class="kab-timeline">
                    @foreach ($milestones as $item)
                        <li class="kab-timeline__item">
                            <div class="kab-timeline__icon" aria-hidden="true">
                                <i class="{{ $item->icon ?: 'fas fa-flag' }}"></i>
                            </div>
                            <span class="kab-timeline__dot" aria-hidden="true"></span>
                            <strong class="kab-timeline__year">{{ $item->year_label }}</strong>
                            <h3 class="kab-timeline__title">{{ $item->title }}</h3>
                            @if ($item->description)
                                <p class="kab-timeline__desc">{{ $item->description }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    {{-- CTA — homepage-style dark rounded band --}}
    @if ($settings->show_cta && ($settings->cta_title || $settings->cta_body))
        <section class="kab-section kab-cta-wrap">
            <div class="kab-wrap">
                <div class="kab-cta" @if ($ctaImage) style="--kab-cta-image: url('{{ $ctaImage }}')" @endif>
                    <svg class="kab-cta__waves" viewBox="0 0 1200 320" preserveAspectRatio="none" aria-hidden="true">
                        <path d="M0 190C240 130 480 260 760 200C980 155 1100 180 1200 165V320H0V190Z" fill="#076E57"/>
                        <path d="M0 245C300 210 540 295 860 245C1040 218 1130 230 1200 220V320H0V245Z" fill="#93B029" fill-opacity="0.45"/>
                    </svg>
                    <div class="kab-cta__inner">
                        <div class="kab-cta__copy">
                            <span class="kab-cta__badge">شروع همکاری هوشمند</span>
                            @if ($settings->cta_title)
                                <h2>{{ $settings->cta_title }}</h2>
                            @endif
                            @if ($settings->cta_body)
                                <p>{{ $settings->cta_body }}</p>
                            @endif
                        </div>
                        <div class="kab-cta__actions">
                            @if ($settings->cta_button_label)
                                <a href="{{ $ctaUrl }}" class="kab-btn kab-btn--gold">{{ $settings->cta_button_label }}</a>
                            @endif
                            <a href="{{ route('consultation.booking') }}" class="kab-btn kab-btn--ghost">رزرو مشاوره</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif
</div>
@endsection
