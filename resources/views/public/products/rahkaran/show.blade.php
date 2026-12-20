@extends('layouts.public')

@section('title_suffix', '')

@php
    $tel = $contactPhoneTel ?? '';
    $isCloud = $variant === 'cloud';
@endphp

@push('styles')
    @vite(['resources/css/public/rahkaran.css'])
@endpush

@section('content')
<div class="kpa-page kpa-rk {{ $isCloud ? 'kpa-rk--cloud' : '' }}">
    @if ($isCloud && !empty($catalog['domains']))
        <section class="kpa-rkx-hero" aria-label="معرفی">
            <svg class="kpa-rkx-hero__blob kpa-rkx-hero__blob--tl" viewBox="0 0 600 600" aria-hidden="true">
                <path d="M446.5,332.5Q416,415,335.5,453.5Q255,492,174.5,451Q94,410,77,322.5Q60,235,112,160.5Q164,86,253.5,79Q343,72,410,136Q477,200,446.5,332.5Z" fill="#076E57" fill-opacity="0.08"/>
            </svg>
            <svg class="kpa-rkx-hero__blob kpa-rkx-hero__blob--br" viewBox="0 0 600 600" aria-hidden="true">
                <path d="M465,342Q432,434,341.5,468.5Q251,503,167,454Q83,405,69.5,310Q56,215,121,144.5Q186,74,280,79.5Q374,85,436,167.5Q498,250,465,342Z" fill="#93B029" fill-opacity="0.14"/>
            </svg>
            <div class="kpa-rkx-wrap kpa-rkx-hero__grid">
                <div class="kpa-rkx-hero__copy">
                    <p class="kpa-rkx-kicker"><span class="kpa-rkx-kicker__dot" aria-hidden="true"></span>{{ $page['eyebrow'] }}</p>
                    <h1>{{ $page['title'] }}</h1>
                    <p class="kpa-rkx-hero__lead">{{ $page['lead'] }}</p>
                    <div class="kpa-rkx-hero__actions">
                        <a href="#rahkaran-inquire" class="kpa-rkx-btn kpa-rkx-btn--gold" data-rk-request="consultation">
                            {{ $page['cta_button_label'] ?? ($product->cta_label ?? 'درخواست مشاوره') }}
                        </a>
                        <a href="#rahkaran-domains" class="kpa-rkx-btn kpa-rkx-btn--line">مشاهده حوزه‌ها</a>
                    </div>
                    @if ($tel !== '')
                        <a href="tel:{{ $tel }}" class="kpa-rkx-hero__phone">تماس با کارشناسان · <span dir="ltr">{{ $contactPhone }}</span></a>
                    @endif
                </div>

                <div class="kpa-rkx-org" aria-hidden="true">
                    <p class="kpa-rkx-org__caption">یک سامانه، همه واحدهای سازمان</p>
                    <div class="kpa-rkx-org__stage">
                        <span class="kpa-rkx-org__node kpa-rkx-org__node--n">مالی</span>
                        <span class="kpa-rkx-org__node kpa-rkx-org__node--ne">فروش</span>
                        <span class="kpa-rkx-org__node kpa-rkx-org__node--e">انبار</span>
                        <span class="kpa-rkx-org__node kpa-rkx-org__node--se">تولید</span>
                        <span class="kpa-rkx-org__node kpa-rkx-org__node--s">بهای تمام‌شده</span>
                        <span class="kpa-rkx-org__node kpa-rkx-org__node--sw">سرمایه انسانی</span>
                        <span class="kpa-rkx-org__node kpa-rkx-org__node--w">پخش</span>
                        <span class="kpa-rkx-org__node kpa-rkx-org__node--nw">مکاتبات</span>
                        <strong class="kpa-rkx-org__core">راهکاران<br>ابری</strong>
                    </div>
                </div>
            </div>
        </section>

        <div class="kpa-rkx-wrap kpa-rkx-crumb">
            <x-public.ui.breadcrumb :items="[
                ['label' => 'صفحه اصلی', 'url' => route('home')],
                ['label' => 'راهکاران ابری'],
            ]" />
        </div>

        <section class="kpa-rkx-intro">
            <div class="kpa-rkx-wrap kpa-rkx-intro__grid">
                <h2>{{ $page['intro_title'] }}</h2>
                <div>
                    @foreach ($page['intro_body'] as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="kpa-rkx-domains" id="rahkaran-domains" aria-labelledby="rahkaran-domains-title">
            <div class="kpa-rkx-wrap">
                <header class="kpa-rkx-sectionhead">
                    <h2 id="rahkaran-domains-title">حوزه‌های کاری راهکاران</h2>
                    <p>{{ $catalog['note'] }}</p>
                </header>

                <nav class="kpa-rkx-jump" aria-label="دسترسی سریع به حوزه‌ها">
                    @foreach ($catalog['domains'] as $domain)
                        <a href="#domain-{{ $domain['id'] }}">{{ $domain['title'] }}</a>
                    @endforeach
                </nav>

                <div class="kpa-rkx-bento">
                    @foreach ($catalog['domains'] as $index => $domain)
                        @php
                            $cloudModules = collect($domain['modules'])->where('listed_on_cloud', true);
                        @endphp
                        <a href="#domain-{{ $domain['id'] }}" class="kpa-rkx-tile kpa-rkx-tile--{{ $domain['id'] }} {{ $index === 0 ? 'is-feature' : '' }}">
                            <span class="kpa-rkx-tile__icon" aria-hidden="true"><i class="{{ $domain['icon'] }}"></i></span>
                            <strong>{{ $domain['title'] }}</strong>
                            <span class="kpa-rkx-tile__count">{{ $cloudModules->count() }} سیستم در راهکاران ابری</span>
                            @if ($index === 0)
                                <span class="kpa-rkx-tile__summary">{{ $domain['summary'] }}</span>
                                <span class="kpa-rkx-tile__chips">
                                    @foreach ($cloudModules as $module)
                                        <span>{{ $module['title'] }}</span>
                                    @endforeach
                                </span>
                            @else
                                <em>{{ $cloudModules->take(3)->pluck('title')->implode('، ') }}</em>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="kpa-rkx-unity" id="rahkaran-unity" aria-labelledby="rahkaran-unity-title">
            <div class="kpa-rkx-wrap">
                <header class="kpa-rkx-sectionhead kpa-rkx-sectionhead--light">
                    <h2 id="rahkaran-unity-title">یکپارچگی اطلاعات در سازمان</h2>
                    <p>راهکاران واحدهای جدا را به یک جریان واحد وصل می‌کند؛ از فروش و انبار تا مالی، تولید و بهای تمام‌شده.</p>
                </header>

                <div class="kpa-rkx-mesh" aria-hidden="true">
                    <span class="kpa-rkx-mesh__item">فروش و پخش</span>
                    <span class="kpa-rkx-mesh__item">انبار و تدارکات</span>
                    <span class="kpa-rkx-mesh__item">مالی</span>
                    <strong class="kpa-rkx-mesh__core">راهکاران</strong>
                    <span class="kpa-rkx-mesh__item">بهای تمام‌شده</span>
                    <span class="kpa-rkx-mesh__item">سرمایه انسانی</span>
                    <span class="kpa-rkx-mesh__item">کارخانه</span>
                    <span class="kpa-rkx-mesh__item">مکاتبات</span>
                </div>

                <div class="kpa-rkx-flow">
                    <article>
                        <span>فروش و پخش</span>
                        <h3>سفارش تا موجودی</h3>
                        <p>سفارش، قرارداد و توزیع ثبت می‌شود و موجودی همان لحظه کنترل می‌شود.</p>
                    </article>
                    <article>
                        <span>انبار و تدارکات</span>
                        <h3>ورود تا تأمین</h3>
                        <p>ورود، خروج، بچ و سریال به خرید و تأمین وصل است.</p>
                    </article>
                    <article>
                        <span>مالی</span>
                        <h3>اسناد تا دفترکل</h3>
                        <p>اسناد فروش، انبار و دریافت و پرداخت در دفترکل جمع می‌شود.</p>
                    </article>
                    <article>
                        <span>بهای تمام‌شده</span>
                        <h3>عملیات تا بها</h3>
                        <p>مواد، دستمزد و سربار از عملیات به حسابداری مدیریت می‌رسد.</p>
                    </article>
                </div>

                <div class="kpa-rkx-unity__sides">
                    <p><i class="fas fa-users" aria-hidden="true"></i> سرمایه انسانی کارکرد و حکم را به جبران خدمات و مالی می‌رساند.</p>
                    <p><i class="fas fa-industry" aria-hidden="true"></i> کارخانه عملکرد تولید، کیفیت و نگهداری را به انبار و بها وصل می‌کند.</p>
                </div>
            </div>
        </section>

        <section class="kpa-rkx-catalog" id="rahkaran-catalog" aria-labelledby="rahkaran-catalog-title">
            <div class="kpa-rkx-wrap">
                <header class="kpa-rkx-sectionhead">
                    <h2 id="rahkaran-catalog-title">ماژول‌ها و حوزه‌های کاری راهکاران</h2>
                    <p>هر حوزه را انتخاب کنید و جزئیات سیستم را ببینید. متن کامل با انتخاب ماژول نمایش داده می‌شود.</p>
                </header>

                @foreach ($catalog['domains'] as $domain)
                    <section class="kpa-rkx-domain" id="domain-{{ $domain['id'] }}" data-rk-explorer aria-labelledby="domain-title-{{ $domain['id'] }}">
                        <div class="kpa-rkx-domain__intro">
                            <h3 id="domain-title-{{ $domain['id'] }}">{{ $domain['title'] }}</h3>
                            <p>{{ $domain['summary'] }}</p>
                        </div>

                        <div class="kpa-rkx-domain__body">
                            <div class="kpa-rkx-index" role="tablist" aria-label="ماژول‌های {{ $domain['title'] }}">
                                @foreach ($domain['modules'] as $moduleIndex => $module)
                                    <button
                                        type="button"
                                        class="kpa-rkx-index__item {{ $moduleIndex === 0 ? 'is-active' : '' }}"
                                        role="tab"
                                        id="tab-{{ $module['id'] }}"
                                        aria-controls="module-{{ $module['id'] }}"
                                        aria-selected="{{ $moduleIndex === 0 ? 'true' : 'false' }}"
                                        data-rk-module="{{ $module['id'] }}"
                                    >
                                        <i class="{{ $module['icon'] }}" aria-hidden="true"></i>
                                        <span>{{ $module['title'] }}</span>
                                        <small>{{ $module['listed_on_cloud'] ? 'راهکاران ابری' : 'خانواده راهکاران' }}</small>
                                    </button>
                                @endforeach
                            </div>

                            <div class="kpa-rkx-reader">
                                @foreach ($domain['modules'] as $moduleIndex => $module)
                                    <article
                                        class="kpa-rkx-panel"
                                        id="module-{{ $module['id'] }}"
                                        role="tabpanel"
                                        aria-labelledby="tab-{{ $module['id'] }}"
                                        @if ($moduleIndex !== 0) hidden @endif
                                    >
                                        <div class="kpa-rkx-panel__head">
                                            <span class="kpa-rkx-panel__icon" aria-hidden="true"><i class="{{ $module['icon'] }}"></i></span>
                                            <div>
                                                <h4>{{ $module['title'] }}</h4>
                                                <p>{{ $module['listed_on_cloud'] ? 'در فهرست رسمی راهکاران ابری' : 'در معرفی خانواده راهکاران' }}</p>
                                            </div>
                                        </div>
                                        <p class="kpa-rkx-panel__summary">{{ $module['summary'] }}</p>
                                        <div class="kpa-rkx-panel__caps">
                                            <h5>امکانات اصلی</h5>
                                            <ul>
                                                @foreach ($module['capabilities'] as $item)
                                                    <li>{{ $item }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                        <details class="kpa-rkx-more">
                                            <summary>فرآیندها و مزیت برای سازمان</summary>
                                            <div class="kpa-rkx-panel__cols">
                                                <div>
                                                    <h5>فرآیندهای تحت پوشش</h5>
                                                    <ul>
                                                        @foreach ($module['processes'] as $item)
                                                            <li>{{ $item }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                                <div>
                                                    <h5>مزیت برای سازمان</h5>
                                                    <ul>
                                                        @foreach ($module['benefits'] as $item)
                                                            <li>{{ $item }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            </div>
                                        </details>
                                        <a href="#rahkaran-inquire" class="kpa-rkx-panel__cta" data-rk-request="consultation">مشاوره درباره این ماژول</a>
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endforeach
            </div>
        </section>

        <section class="kpa-rkx-notes">
            <div class="kpa-rkx-wrap kpa-rkx-notes__grid">
                <div>
                    <h2>{{ $page['problems_title'] }}</h2>
                    <ul>
                        @foreach ($page['problems'] as $item)
                            <li>
                                <strong>{{ $item['title'] }}</strong>
                                <span>{{ $item['body'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h2>{{ $page['benefits_title'] }}</h2>
                    <ul class="kpa-rkx-notes__plain">
                        @foreach ($page['benefits'] as $benefit)
                            <li>{{ $benefit }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        <section class="kpa-rkx-notes kpa-rkx-notes--soft">
            <div class="kpa-rkx-wrap kpa-rkx-notes__grid">
                <div>
                    <h2>{{ $page['audience_title'] }}</h2>
                    <ul class="kpa-rkx-notes__plain">
                        @foreach ($page['audience'] as $row)
                            <li>{{ $row }}</li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h2>{{ $page['model_title'] }}</h2>
                    <ul>
                        @foreach ($page['model_points'] as $point)
                            <li>
                                <strong>{{ $point['title'] }}</strong>
                                <span>{{ $point['body'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        <section class="kpa-rkx-faq">
            <div class="kpa-rkx-wrap">
                <h2>سؤالات متداول</h2>
                @foreach ($page['faqs'] as $faq)
                    <details>
                        <summary>{{ $faq['q'] }}</summary>
                        <p>{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @else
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
    @endif

    <div class="{{ $isCloud ? 'kpa-rkx-close' : 'kpa-rk-wrap' }}">
        <section class="{{ $isCloud ? 'kpa-rkx-cta' : 'kpa-rk-cta' }}" id="rahkaran-inquire" aria-label="درخواست مشاوره">
            <div class="{{ $isCloud ? 'kpa-rkx-wrap kpa-rkx-cta__grid' : '' }}">
                <div>
                    <h2>{{ $page['cta_title'] }}</h2>
                    <p>{{ $page['cta_body'] }}</p>
                    @if ($isCloud)
                        <div class="kpa-rkx-cta__choices">
                            <a href="#rahkaran-inquire" class="kpa-rkx-btn kpa-rkx-btn--gold" data-rk-request="consultation">درخواست مشاوره</a>
                            <a href="#rahkaran-inquire" class="kpa-rkx-btn kpa-rkx-btn--line" data-rk-request="quote">استعلام</a>
                            <a href="#rahkaran-inquire" class="kpa-rkx-btn kpa-rkx-btn--line" data-rk-request="demo">درخواست دمو</a>
                        </div>
                    @endif
                    @if ($tel !== '')
                        <div style="margin-top:1rem">
                            <a href="tel:{{ $tel }}" class="{{ $isCloud ? 'kpa-rkx-hero__phone' : 'kpa-rk-btn kpa-rk-btn--gold' }}">
                                @unless ($isCloud)<i class="fas fa-phone" aria-hidden="true"></i>@endunless
                                <span dir="ltr">{{ $contactPhone }}</span>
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
                    @if ($isCloud)
                        <div class="kpa-rk-form__full" style="margin-bottom:0.75rem">
                            <label for="rk-request-type">نوع درخواست</label>
                            <select id="rk-request-type" name="request_type">
                                <option value="consultation" @selected(old('request_type', 'consultation') === 'consultation')>مشاوره</option>
                                <option value="quote" @selected(old('request_type') === 'quote')>استعلام</option>
                                <option value="demo" @selected(old('request_type') === 'demo')>درخواست دمو</option>
                            </select>
                        </div>
                    @endif
                    <div class="hp" aria-hidden="true">
                        <label for="rk-website">وب‌سایت</label>
                        <input id="rk-website" type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    @if ($errors->any())
                        <div class="error" role="alert" style="margin-bottom:0.65rem">لطفاً موارد مشخص‌شده را اصلاح کنید.</div>
                    @endif

                    @if (session('success'))
                        <div class="kpa-rkx-success" role="status">{{ session('success') }}</div>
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
                        ثبت درخواست
                    </button>
                </form>
            </div>
        </section>
    </div>
</div>
@if ($isCloud)
<script>
    document.querySelectorAll('[data-rk-request]').forEach(function (link) {
        link.addEventListener('click', function () {
            var select = document.getElementById('rk-request-type');
            if (select) {
                select.value = link.getAttribute('data-rk-request');
            }
        });
    });

    document.querySelectorAll('[data-rk-explorer]').forEach(function (explorer) {
        explorer.querySelectorAll('[data-rk-module]').forEach(function (button) {
            button.addEventListener('click', function () {
                var id = button.getAttribute('data-rk-module');
                explorer.querySelectorAll('[data-rk-module]').forEach(function (item) {
                    var active = item === button;
                    item.classList.toggle('is-active', active);
                    item.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                explorer.querySelectorAll('.kpa-rkx-panel').forEach(function (panel) {
                    panel.hidden = panel.id !== 'module-' + id;
                });
            });
        });
    });

    function openModuleFromHash() {
        if (location.hash.indexOf('#module-') !== 0) {
            return;
        }
        var panel = document.querySelector(location.hash);
        if (!panel) {
            return;
        }
        var explorer = panel.closest('[data-rk-explorer]');
        var button = explorer ? explorer.querySelector('[data-rk-module="' + location.hash.replace('#module-', '') + '"]') : null;
        if (button) {
            button.click();
        }
        panel.scrollIntoView({ block: 'start' });
    }

    openModuleFromHash();
    window.addEventListener('hashchange', openModuleFromHash);
</script>
@endif
@endsection
