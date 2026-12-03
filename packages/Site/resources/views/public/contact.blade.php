@extends('layouts.public')

@section('title_suffix', '')

@php
    $phoneRaw = preg_replace('/\D+/', '', (string) $contactPhone);
    $phone2 = trim((string) ($contactPhone2 ?? ''));
    $phone2Raw = preg_replace('/\D+/', '', $phone2);
    $whatsapp = trim((string) ($contactWhatsapp ?? ''));
    $bale = trim((string) ($contactBale ?? ''));
    $hours = trim((string) ($workingHours ?? ''));
    $instagram = trim((string) ($socialInstagram ?? ''));
    $telegram = trim((string) ($socialTelegram ?? ''));
    $linkedin = trim((string) ($socialLinkedin ?? ''));
@endphp

@push('styles')
    @vite(['resources/css/public/contact-mobile.css'])
@endpush

@section('content')
<div class="kpa-page kpa-contact">
    {{-- Desktop hero --}}
    <div class="hidden md:block">
        <x-public.ui.page-hero
            eyebrow="ارتباط با ما"
            title="تماس با کویر پرداز ارگ"
            lead="برای مشاوره، درخواست دموی رایگان و استعلام قیمت، با تیم ما در ارتباط باشید"
        />
    </div>

    {{-- Mobile hero --}}
    <header class="kpa-ct-hero md:hidden">
        <span class="kpa-ct-hero__eyebrow">ارتباط با ما</span>
        <h1>تماس با کویر پرداز ارگ</h1>
        <p>برای مشاوره، دمو و استعلام قیمت، از راه‌های زیر با ما در ارتباط باشید.</p>
        @if ($phoneRaw !== '')
            <a href="tel:{{ $phoneRaw }}" class="kpa-ct-hero__cta">
                <i class="fas fa-phone" aria-hidden="true"></i>
                تماس تلفنی
            </a>
        @endif
    </header>

    <div class="kpa-page-wrap pb-16 kpa-ct-wrap">
        <div class="hidden md:block">
            <x-public.ui.breadcrumb :items="[
                ['label' => 'خانه', 'url' => route('home')],
                ['label' => 'تماس با ما'],
            ]" />
        </div>

        <div class="kpa-ct-layout">
            <aside class="kpa-ct-methods" aria-label="راه‌های تماس">
                <h2 class="kpa-ct-methods__title">
                    <i class="fas fa-headset" aria-hidden="true"></i>
                    راه‌های تماس
                </h2>

                @if (trim((string) $address) !== '')
                    <div class="kpa-ct-card">
                        <span class="kpa-ct-card__icon"><i class="fas fa-location-dot"></i></span>
                        <div class="kpa-ct-card__body">
                            <strong>آدرس</strong>
                            <span>{{ $address }}</span>
                        </div>
                    </div>
                @endif

                @if ($phoneRaw !== '')
                    <a href="tel:{{ $phoneRaw }}" class="kpa-ct-card kpa-ct-card--action">
                        <span class="kpa-ct-card__icon"><i class="fas fa-phone"></i></span>
                        <div class="kpa-ct-card__body">
                            <strong>تلفن تماس</strong>
                            <span dir="ltr">{{ $contactPhone }}</span>
                        </div>
                        <i class="fas fa-chevron-left kpa-ct-card__chev" aria-hidden="true"></i>
                    </a>
                @endif

                @if ($phone2Raw !== '')
                    <a href="tel:{{ $phone2Raw }}" class="kpa-ct-card kpa-ct-card--action">
                        <span class="kpa-ct-card__icon"><i class="fas fa-phone-volume"></i></span>
                        <div class="kpa-ct-card__body">
                            <strong>تلفن دوم</strong>
                            <span dir="ltr">{{ $phone2 }}</span>
                        </div>
                        <i class="fas fa-chevron-left kpa-ct-card__chev" aria-hidden="true"></i>
                    </a>
                @endif

                @if (trim((string) $contactEmail) !== '')
                    <a href="mailto:{{ $contactEmail }}" class="kpa-ct-card kpa-ct-card--action">
                        <span class="kpa-ct-card__icon"><i class="fas fa-envelope"></i></span>
                        <div class="kpa-ct-card__body">
                            <strong>پست الکترونیک</strong>
                            <span dir="ltr">{{ $contactEmail }}</span>
                        </div>
                        <i class="fas fa-chevron-left kpa-ct-card__chev" aria-hidden="true"></i>
                    </a>
                @endif

                @if ($whatsapp !== '')
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="kpa-ct-card kpa-ct-card--action">
                        <span class="kpa-ct-card__icon kpa-ct-card__icon--wa"><i class="fab fa-whatsapp"></i></span>
                        <div class="kpa-ct-card__body">
                            <strong>واتساپ</strong>
                            <span>گفت‌وگو در واتساپ</span>
                        </div>
                        <i class="fas fa-chevron-left kpa-ct-card__chev" aria-hidden="true"></i>
                    </a>
                @endif

                @if ($bale !== '')
                    <a href="{{ $bale }}" target="_blank" rel="noopener noreferrer" class="kpa-ct-card kpa-ct-card--action">
                        <span class="kpa-ct-card__icon"><i class="fas fa-comment-dots"></i></span>
                        <div class="kpa-ct-card__body">
                            <strong>بله</strong>
                            <span>پیام در پیام‌رسان بله</span>
                        </div>
                        <i class="fas fa-chevron-left kpa-ct-card__chev" aria-hidden="true"></i>
                    </a>
                @endif

                @if ($hours !== '')
                    <div class="kpa-ct-card">
                        <span class="kpa-ct-card__icon"><i class="fas fa-clock"></i></span>
                        <div class="kpa-ct-card__body">
                            <strong>ساعات کاری</strong>
                            <span>{{ $hours }}</span>
                        </div>
                    </div>
                @endif

                @if ($instagram !== '' || $telegram !== '' || $linkedin !== '')
                    <div class="kpa-ct-social">
                        @if ($instagram !== '')
                            <a href="{{ $instagram }}" target="_blank" rel="noopener noreferrer" aria-label="اینستاگرام"><i class="fab fa-instagram"></i></a>
                        @endif
                        @if ($telegram !== '')
                            <a href="{{ $telegram }}" target="_blank" rel="noopener noreferrer" aria-label="تلگرام"><i class="fab fa-telegram-plane"></i></a>
                        @endif
                        @if ($linkedin !== '')
                            <a href="{{ $linkedin }}" target="_blank" rel="noopener noreferrer" aria-label="لینکدین"><i class="fab fa-linkedin-in"></i></a>
                        @endif
                    </div>
                @endif

                <div class="kpa-ct-note">
                    <i class="fas fa-circle-info" aria-hidden="true"></i>
                    <span>پاسخگویی پیام‌ها حداکثر در یک روز کاری انجام می‌شود.</span>
                </div>
            </aside>

            <section class="kpa-ct-form" aria-label="ارسال پیام">
                <div class="kpa-ct-form__head">
                    <h2><i class="fas fa-paper-plane" aria-hidden="true"></i> ارسال پیام</h2>
                    <span class="kpa-ct-form__badge"><i class="fas fa-shield-halved"></i> اطلاعات محرمانه</span>
                </div>

                <form method="POST" action="{{ route('contact.store') }}" class="kpa-ct-form__body" onsubmit="var b=this.querySelector('[type=submit]'); if(b){b.disabled=true;}">
                    @csrf

                    @if ($errors->any())
                        <div class="kpa-ct-alert kpa-ct-alert--error" role="alert">
                            <i class="fas fa-circle-exclamation"></i>
                            <span>در ارسال فرم مشکلی وجود دارد؛ موارد زیر را بررسی کنید.</span>
                        </div>
                    @endif

                    <div class="kpa-ct-fields">
                        <div class="kpa-ui-field">
                            <label for="contact-name">نام و نام خانوادگی *</label>
                            <input id="contact-name" type="text" name="name" value="{{ old('name') }}" placeholder="نام خود را وارد کنید" required autocomplete="name">
                            @error('name') <span class="error">{{ $message }}</span> @enderror
                        </div>
                        <div class="kpa-ui-field">
                            <label for="contact-email">پست الکترونیک *</label>
                            <input id="contact-email" type="email" name="email" value="{{ old('email') }}" placeholder="ایمیل خود را وارد کنید" required autocomplete="email">
                            @error('email') <span class="error">{{ $message }}</span> @enderror
                        </div>
                        <div class="kpa-ui-field">
                            <label for="contact-phone">شماره تماس *</label>
                            <input id="contact-phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="۰۹۱۲۳۴۵۶۷۸۹" required autocomplete="tel" inputmode="tel">
                            @error('phone') <span class="error">{{ $message }}</span> @enderror
                        </div>
                        <div class="kpa-ui-field">
                            <label for="contact-company">نام شرکت / سازمان</label>
                            <input id="contact-company" type="text" name="company" value="{{ old('company') }}" placeholder="(اختیاری)" autocomplete="organization">
                        </div>
                        <div class="kpa-ui-field kpa-ct-fields__full">
                            <label for="contact-subject">موضوع پیام *</label>
                            <input id="contact-subject" type="text" name="subject" value="{{ old('subject') }}" placeholder="موضوع پیام را بنویسید" required>
                            @error('subject') <span class="error">{{ $message }}</span> @enderror
                        </div>
                        <div class="kpa-ui-field kpa-ct-fields__full">
                            <label>نوع خدمت مورد نیاز</label>
                            <div class="kpa-ct-services">
                                @foreach ([
                                    'consultation' => 'مشاوره حسابداری',
                                    'demo' => 'درخواست دموی رایگان',
                                    'quote' => 'استعلام قیمت',
                                    'support' => 'پشتیبانی فنی',
                                ] as $val => $label)
                                    <label class="kpa-ct-service">
                                        <input type="radio" name="service_type" value="{{ $val }}" {{ old('service_type') === $val ? 'checked' : '' }}>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="kpa-ct-hint">در صورت عدم انتخاب، پیام در دسته «پشتیبانی فنی» ثبت می‌شود.</p>
                        </div>
                        <div class="kpa-ui-field kpa-ct-fields__full">
                            <label for="contact-message">متن پیام *</label>
                            <textarea id="contact-message" name="message" rows="5" placeholder="پیام خود را بنویسید..." required>{{ old('message') }}</textarea>
                            @error('message') <span class="error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <button type="submit" class="kpa-ct-submit">
                        <i class="fas fa-paper-plane" aria-hidden="true"></i>
                        ارسال پیام
                    </button>
                </form>
            </section>
        </div>

        <div class="kpa-ct-footer-cta md:hidden">
            <a href="{{ route('consultation.booking') }}">رزرو جلسه مشاوره آنلاین <i class="fas fa-arrow-left"></i></a>
        </div>
    </div>
</div>
@endsection
