@extends('layouts.public')

@section('title_suffix', '')

@php
    $tel = $contactPhoneTel ?? '';
@endphp

@push('styles')
    @vite(['resources/css/public/rahkaran.css'])
@endpush

@section('content')
<div class="kpa-rk">
    <section class="kpa-rk-hero" aria-label="معرفی">
        <div class="kpa-rk-wrap kpa-rk-hero__grid">
            <div>
                <span class="kpa-rk-hero__eyebrow">
                    <span style="width:0.45rem;height:0.45rem;border-radius:999px;background:#93B029;display:inline-block"></span>
                    {{ $page['eyebrow'] }}
                </span>
                <h1>{{ $page['title'] }}</h1>
                <p class="kpa-rk-hero__lead">{{ $page['lead'] }}</p>
                <div class="kpa-rk-hero__actions">
                    @if ($tel !== '')
                        <a href="tel:{{ $tel }}" class="kpa-rk-btn kpa-rk-btn--dark">
                            <i class="fas fa-phone" aria-hidden="true"></i>
                            تماس با کارشناسان
                        </a>
                    @endif
                    <a href="#rahkaran-inquire" class="kpa-rk-btn kpa-rk-btn--gold">
                        <i class="fas fa-headset" aria-hidden="true"></i>
                        {{ $page['cta_button_label'] ?? ($product->cta_label ?? 'درخواست مشاوره') }}
                    </a>
                </div>
            </div>
            <div class="kpa-rk-hero__media">
                <img src="{{ $page['hero_image'] }}" alt="{{ $page['hero_alt'] }}" width="960" height="600" fetchpriority="high">
            </div>
        </div>
    </section>

    <section class="kpa-rk-section">
        <div class="kpa-rk-wrap">
            <header class="kpa-rk-head">
                <h2>{{ $page['intro_title'] }}</h2>
            </header>
            <div class="kpa-rk-intro">
                @foreach ($page['intro_body'] as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
        </div>
    </section>

    <section class="kpa-rk-section kpa-rk-section--soft">
        <div class="kpa-rk-wrap">
            <header class="kpa-rk-head">
                <h2>{{ $page['problems_title'] }}</h2>
            </header>
            <div class="kpa-rk-grid kpa-rk-grid--2">
                @foreach ($page['problems'] as $item)
                    <article class="kpa-rk-card">
                        <span class="kpa-rk-card__icon" aria-hidden="true"><i class="{{ $item['icon'] }}"></i></span>
                        <h3>{{ $item['title'] }}</h3>
                        <p>{{ $item['body'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="kpa-rk-section">
        <div class="kpa-rk-wrap">
            <header class="kpa-rk-head">
                <h2>{{ $page['benefits_title'] }}</h2>
            </header>
            <ul class="kpa-rk-list">
                @foreach ($page['benefits'] as $benefit)
                    <li><i class="fas fa-check" aria-hidden="true"></i><span>{{ $benefit }}</span></li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="kpa-rk-section kpa-rk-section--soft">
        <div class="kpa-rk-wrap">
            <header class="kpa-rk-head">
                <h2>{{ $page['modules_title'] }}</h2>
                <p>{{ $page['modules_lead'] }}</p>
            </header>
            <div class="kpa-rk-grid kpa-rk-grid--3">
                @foreach ($page['modules'] as $module)
                    <article class="kpa-rk-card">
                        <h3>{{ $module['title'] }}</h3>
                        <ul>
                            @foreach ($module['items'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="kpa-rk-section">
        <div class="kpa-rk-wrap">
            <header class="kpa-rk-head">
                <h2>{{ $page['audience_title'] }}</h2>
            </header>
            <ul class="kpa-rk-list">
                @foreach ($page['audience'] as $row)
                    <li><i class="fas fa-building" aria-hidden="true"></i><span>{{ $row }}</span></li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="kpa-rk-section kpa-rk-section--soft">
        <div class="kpa-rk-wrap">
            <header class="kpa-rk-head">
                <h2>{{ $page['model_title'] }}</h2>
            </header>
            <div class="kpa-rk-grid kpa-rk-grid--2">
                @foreach ($page['model_points'] as $point)
                    <article class="kpa-rk-card">
                        <h3>{{ $point['title'] }}</h3>
                        <p>{{ $point['body'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="kpa-rk-section">
        <div class="kpa-rk-wrap">
            <header class="kpa-rk-head">
                <h2>سؤالات متداول</h2>
            </header>
            <div class="kpa-rk-faq">
                @foreach ($page['faqs'] as $faq)
                    <details>
                        <summary>{{ $faq['q'] }}</summary>
                        <p>{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <div class="kpa-rk-wrap">
        <section class="kpa-rk-cta" id="rahkaran-inquire" aria-label="درخواست مشاوره">
            <div>
                <h2>{{ $page['cta_title'] }}</h2>
                <p>{{ $page['cta_body'] }}</p>
                @if ($tel !== '')
                    <div style="margin-top:1rem">
                        <a href="tel:{{ $tel }}" class="kpa-rk-btn kpa-rk-btn--gold">
                            <i class="fas fa-phone" aria-hidden="true"></i>
                            {{ $contactPhone }}
                        </a>
                    </div>
                @endif
                @if(!empty($sibling['available']))
                <div class="kpa-rk-sibling">
                    <span>مدل دیگر خانواده راهکاران:</span>
                    <a href="{{ $sibling['url'] }}">{{ $sibling['label'] }} · {{ $sibling['hint'] }}</a>
                </div>
                @endif
            </div>

            <form method="POST" action="{{ route('products.rahkaran.inquire') }}" class="kpa-rk-form" novalidate>
                @csrf
                <input type="hidden" name="variant" value="{{ $variant }}">
                <div class="hp" aria-hidden="true">
                    <label for="rk-website">وب‌سایت</label>
                    <input id="rk-website" type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                @if ($errors->any())
                    <div class="error" role="alert" style="margin-bottom:0.65rem">لطفاً موارد مشخص‌شده را اصلاح کنید.</div>
                @endif

                <div class="kpa-rk-form__grid">
                    <div>
                        <label for="rk-name">نام و نام خانوادگی *</label>
                        <input id="rk-name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name">
                        @error('name') <span class="error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="rk-phone">شماره تماس *</label>
                        <input id="rk-phone" type="tel" name="phone" value="{{ old('phone') }}" required inputmode="tel" autocomplete="tel">
                        @error('phone') <span class="error">{{ $message }}</span> @enderror
                    </div>
                    <div class="kpa-rk-form__full">
                        <label for="rk-company">نام شرکت / سازمان</label>
                        <input id="rk-company" type="text" name="company" value="{{ old('company') }}" autocomplete="organization">
                    </div>
                    <div class="kpa-rk-form__full">
                        <label for="rk-message">توضیحات</label>
                        <textarea id="rk-message" name="message" rows="4" placeholder="نیاز، تعداد کاربران یا سوال خود را بنویسید">{{ old('message') }}</textarea>
                        @error('message') <span class="error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <button type="submit" class="kpa-rk-btn kpa-rk-btn--dark" style="width:100%;margin-top:0.85rem">
                    <i class="fas fa-paper-plane" aria-hidden="true"></i>
                    ثبت درخواست مشاوره
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
