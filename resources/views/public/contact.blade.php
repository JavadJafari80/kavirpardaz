@extends('layouts.public')

@section('title_suffix', ' - تماس با ما')

@push('styles')
<style>
    /* ===== Contact page — scoped (kpa-contact) ===== */
    .kpa-contact-layout {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.5rem;
        align-items: start;
    }

    @media (min-width: 1024px) {
        .kpa-contact-layout { grid-template-columns: 340px minmax(0, 1fr); }
    }

    .kpa-contact-item {
        display: flex;
        align-items: flex-start;
        gap: 0.9rem;
        padding: 0.85rem 0;
    }

    .kpa-contact-item + .kpa-contact-item {
        border-top: 1px dashed var(--kpa-border);
    }

    .kpa-contact-item .icon {
        width: 2.5rem;
        height: 2.5rem;
        background: var(--kpa-green-fog);
        border: 1px solid var(--kpa-border);
        border-radius: 0.75rem;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--kpa-green);
        font-size: 0.95rem;
        flex-shrink: 0;
    }

    .kpa-contact-item strong {
        display: block;
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--kpa-text);
        margin-bottom: 0.15rem;
    }

    .kpa-contact-item span,
    .kpa-contact-item a {
        font-size: 0.86rem;
        color: var(--kpa-muted);
        line-height: 1.8;
    }

    .kpa-contact-item a {
        color: var(--kpa-green);
        font-weight: 700;
        text-decoration: none;
        direction: ltr;
        unicode-bidi: embed;
    }

    .kpa-contact-item a:hover { color: var(--kpa-gold-deep); }

    .kpa-contact-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0 1.25rem;
    }

    @media (min-width: 640px) {
        .kpa-contact-grid { grid-template-columns: 1fr 1fr; }
    }

    .kpa-contact-grid .span-2 { grid-column: 1 / -1; }

    .kpa-service-options {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.6rem;
        background: var(--kpa-surface-alt);
        border: 1px solid var(--kpa-border);
        border-radius: var(--kpa-radius);
        padding: 0.9rem;
    }

    @media (min-width: 480px) {
        .kpa-service-options { grid-template-columns: repeat(2, 1fr); }
    }

    .kpa-service-option {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.82rem;
        color: var(--kpa-text);
        cursor: pointer;
        padding: 0.45rem 0.6rem;
        border: 1px solid transparent;
        border-radius: var(--kpa-radius-sm);
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .kpa-service-option:hover {
        background: var(--kpa-green-fog);
        border-color: var(--kpa-border);
    }

    .kpa-service-option input { accent-color: var(--kpa-green); }
</style>
@endpush

@section('content')

    <div class="kpa-container kpa-section">
        <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">خانه</a>
            <span class="sep">/</span>
            <span class="current">تماس با ما</span>
        </nav>

        <section class="kpa-hero">
            <span class="kpa-hero-badge"><i class="fas fa-comments"></i> ارتباط با ما</span>
            <h1>تماس با کویر پرداز ارگ</h1>
            <p>برای مشاوره، درخواست دموی رایگان و استعلام قیمت، با تیم ما در ارتباط باشید</p>
        </section>

        <div class="kpa-contact-layout">
            <!-- Contact info -->
            <aside class="kpa-card kpa-card--pad">
                <h2 class="kpa-card-title mb-2"><i class="fas fa-headset"></i> راه‌های تماس</h2>

                <div class="kpa-contact-item">
                    <span class="icon"><i class="fas fa-map-marker-alt"></i></span>
                    <div>
                        <strong>آدرس</strong>
                        <span>{{ $address }}</span>
                    </div>
                </div>

                <div class="kpa-contact-item">
                    <span class="icon"><i class="fas fa-phone"></i></span>
                    <div>
                        <strong>تلفن تماس</strong>
                        <a href="tel:{{ $contactPhone }}">{{ $contactPhone }}</a>
                    </div>
                </div>

                <div class="kpa-contact-item">
                    <span class="icon"><i class="fas fa-envelope"></i></span>
                    <div>
                        <strong>پست الکترونیک</strong>
                        <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                    </div>
                </div>

                <div class="kpa-contact-item">
                    <span class="icon"><i class="fas fa-clock"></i></span>
                    <div>
                        <strong>ساعات کاری</strong>
                        <span>شنبه تا چهارشنبه: ۸ تا ۱۷</span>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-dashed p-0" style="border-color: var(--kpa-border);">
                    <div class="kpa-alert kpa-alert--info mb-0 mt-4">
                        <i class="fas fa-circle-info"></i>
                        <span>پاسخگویی پیام‌ها حداکثر در یک روز کاری انجام می‌شود.</span>
                    </div>
                </div>
            </aside>

            <!-- Contact form -->
            <div class="kpa-card">
                <div class="kpa-card-head">
                    <h2 class="kpa-card-title"><i class="fas fa-paper-plane"></i> ارسال پیام</h2>
                    <span class="kpa-badge kpa-badge--green"><i class="fas fa-shield-halved text-[0.6rem]"></i> اطلاعات شما محرمانه است</span>
                </div>
                <div class="kpa-card-body">
                    <form method="POST" action="{{ route('contact.store') }}">
                        @csrf

                        @if ($errors->any())
                            <div class="kpa-alert kpa-alert--error" role="alert">
                                <i class="fas fa-circle-exclamation"></i>
                                <span>در ارسال فرم مشکلی وجود دارد؛ موارد زیر را بررسی و اصلاح کنید.</span>
                            </div>
                        @endif

                        <div class="kpa-contact-grid">
                            <div class="kpa-field">
                                <label class="kpa-label" for="contact-name">نام و نام خانوادگی <span class="req">*</span></label>
                                <div class="kpa-input-wrap">
                                    <i class="fas fa-user kpa-input-icon"></i>
                                    <input id="contact-name" type="text" name="name" value="{{ old('name') }}"
                                           placeholder="نام خود را وارد کنید"
                                           class="kpa-input @error('name') is-invalid @enderror" required>
                                </div>
                                @error('name') <div class="kpa-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div> @enderror
                            </div>

                            <div class="kpa-field">
                                <label class="kpa-label" for="contact-email">پست الکترونیک <span class="req">*</span></label>
                                <div class="kpa-input-wrap">
                                    <i class="fas fa-envelope kpa-input-icon"></i>
                                    <input id="contact-email" type="email" name="email" value="{{ old('email') }}"
                                           placeholder="ایمیل خود را وارد کنید"
                                           class="kpa-input @error('email') is-invalid @enderror" required>
                                </div>
                                @error('email') <div class="kpa-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div> @enderror
                            </div>

                            <div class="kpa-field">
                                <label class="kpa-label" for="contact-phone">شماره تماس <span class="req">*</span></label>
                                <div class="kpa-input-wrap">
                                    <i class="fas fa-phone kpa-input-icon"></i>
                                    <input id="contact-phone" type="tel" name="phone" value="{{ old('phone') }}"
                                           placeholder="۰۹۱۲۳۴۵۶۷۸۹"
                                           class="kpa-input @error('phone') is-invalid @enderror" required>
                                </div>
                                @error('phone') <div class="kpa-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div> @enderror
                            </div>

                            <div class="kpa-field">
                                <label class="kpa-label" for="contact-company">نام شرکت / سازمان</label>
                                <div class="kpa-input-wrap">
                                    <i class="fas fa-building kpa-input-icon"></i>
                                    <input id="contact-company" type="text" name="company" value="{{ old('company') }}"
                                           placeholder="(اختیاری) نام شرکت یا سازمان"
                                           class="kpa-input">
                                </div>
                            </div>

                            <div class="kpa-field span-2">
                                <label class="kpa-label" for="contact-subject">موضوع پیام <span class="req">*</span></label>
                                <input id="contact-subject" type="text" name="subject" value="{{ old('subject') }}"
                                       placeholder="موضوع پیام را بنویسید"
                                       class="kpa-input @error('subject') is-invalid @enderror" required>
                                @error('subject') <div class="kpa-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div> @enderror
                            </div>

                            <div class="kpa-field span-2">
                                <label class="kpa-label">نوع خدمت مورد نیاز</label>
                                <div class="kpa-service-options">
                                    <label class="kpa-service-option">
                                        <input type="radio" name="service_type" value="consultation" {{ old('service_type') === 'consultation' ? 'checked' : '' }}>
                                        مشاوره حسابداری
                                    </label>
                                    <label class="kpa-service-option">
                                        <input type="radio" name="service_type" value="demo" {{ old('service_type') === 'demo' ? 'checked' : '' }}>
                                        درخواست دموی رایگان
                                    </label>
                                    <label class="kpa-service-option">
                                        <input type="radio" name="service_type" value="quote" {{ old('service_type') === 'quote' ? 'checked' : '' }}>
                                        استعلام قیمت
                                    </label>
                                    <label class="kpa-service-option">
                                        <input type="radio" name="service_type" value="support" {{ old('service_type') === 'support' ? 'checked' : '' }}>
                                        پشتیبانی فنی
                                    </label>
                                </div>
                                <p class="kpa-hint">در صورت عدم انتخاب، پیام شما در دسته «پشتیبانی فنی» ثبت می‌شود.</p>
                            </div>

                            <div class="kpa-field span-2">
                                <label class="kpa-label" for="contact-message">متن پیام <span class="req">*</span></label>
                                <textarea id="contact-message" name="message" rows="6"
                                          placeholder="پیام خود را بنویسید..."
                                          class="kpa-textarea @error('message') is-invalid @enderror" required>{{ old('message') }}</textarea>
                                @error('message') <div class="kpa-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div> @enderror
                            </div>
                        </div>

                        <button type="submit" class="kpa-btn kpa-btn--primary kpa-btn--lg kpa-btn--block">
                            <i class="fas fa-paper-plane"></i> ارسال پیام
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection
