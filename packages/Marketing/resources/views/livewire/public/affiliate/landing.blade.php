@push('styles')
    @vite('resources/css/public/affiliate.css')
@endpush

<div class="kpa-page kpa-affiliate">
    <div class="kpa-affiliate-wrap">
        <section class="kpa-affiliate-hero">
            <p class="kpa-affiliate-eyebrow">برنامه همکاری در فروش</p>
            <h1>همکاری حرفه‌ای در فروش نرم‌افزارهای کویر پرداز ارگ</h1>
            <p>
                مشتریان را معرفی کنید، مذاکره و سفارش را در پنل اختصاصی پیش ببرید و پس از تأیید فروش توسط مدیر،
                پورسانت را در کیف پول خود دریافت کنید.
            </p>
            <div class="kpa-affiliate-actions">
                @if ($canApply)
                    <a href="#affiliate-apply" class="kpa-affiliate-btn" @click.prevent="document.getElementById('affiliate-apply')?.scrollIntoView({behavior:'smooth'}); $wire.set('apply', true)">درخواست همکاری</a>
                    <a href="{{ route('account.dashboard') }}" class="kpa-affiliate-btn kpa-affiliate-btn--ghost">پنل کاربری</a>
                @elseif (auth()->guest())
                    <a href="{{ route('affiliate.start') }}" class="kpa-affiliate-btn">ثبت‌نام بازاریاب</a>
                    <a href="{{ route('affiliate.start', ['to' => 'login']) }}" class="kpa-affiliate-btn kpa-affiliate-btn--ghost">ورود به حساب</a>
                @endif
            </div>
        </section>

        @if ($canApply)
            <section id="affiliate-apply" class="kpa-affiliate-card" @if($apply) x-data x-init="$el.scrollIntoView({behavior:'smooth'})" @endif>
                <h2>تکمیل درخواست همکاری</h2>
                <p>حساب شما وارد شده است؛ نیازی به ثبت‌نام مجدد نیست. فقط اطلاعات همکاری را تکمیل کنید.</p>
                <form wire:submit="submitApplication" class="kpa-affiliate-form" style="margin-top:1rem">
                    <label>نام <input type="text" wire:model="name">@error('name') <span class="kpa-affiliate-error">{{ $message }}</span> @enderror</label>
                    <label>نام خانوادگی <input type="text" wire:model="last_name"></label>
                    <label>کد ملی <input type="text" wire:model="national_id" dir="ltr"></label>
                    <x-forms.province-city-select
                        :provinces="$provinces"
                        :cities="$cities"
                        :province-id="$provinceId"
                        :nested="true"
                        error-class="kpa-affiliate-error"
                    />
                    <label>آدرس <textarea wire:model="address" rows="2"></textarea></label>
                    <label>سوابق بازاریابی (اختیاری) <textarea wire:model="marketing_experience" rows="3"></textarea></label>
                    <label class="kpa-affiliate-check">
                        <input type="checkbox" wire:model="terms_accepted"> قوانین همکاری را می‌پذیرم
                    </label>
                    @error('terms_accepted') <span class="kpa-affiliate-error">{{ $message }}</span> @enderror
                    <button type="submit" class="kpa-affiliate-btn">ثبت درخواست</button>
                </form>
            </section>
        @endif

        <section class="kpa-affiliate-card">
            <h2>مزایای همکاری</h2>
            <ul class="kpa-affiliate-list">
                <li>مالکیت شفاف مشتری و جلوگیری از تداخل بازاریابان</li>
                <li>اتصال مستقیم به ماشین‌حساب سپیدار، دشت و سپیدار ابری</li>
                <li>پورسانت مبتنی بر نرخ محصول یا نرخ اختصاصی بازاریاب</li>
                <li>کیف پول دفترکل‌محور و درخواست تسویه آنلاین</li>
            </ul>
        </section>

        <section class="kpa-affiliate-card">
            <h2>محصولات قابل بازاریابی</h2>
            <div class="kpa-affiliate-products">
                @forelse($products as $product)
                    <article>
                        <strong>{{ $product->name }}</strong>
                        <span>{{ $product->short_description ?: ($product->isInquiryOnly() ? 'مسیر مشاوره تخصصی' : 'قیمت‌گذاری آنلاین') }}</span>
                    </article>
                @empty
                    <p>به‌زودی فهرست محصولات منتشر می‌شود.</p>
                @endforelse
            </div>
        </section>

        <section class="kpa-affiliate-card">
            <h2>مراحل همکاری</h2>
            <ol class="kpa-affiliate-steps">
                <li>ورود به حساب و تکمیل درخواست همکاری</li>
                <li>بررسی و تأیید حساب توسط مدیر</li>
                <li>ثبت مشتری و تاریخچه مذاکره</li>
                <li>پیکربندی سفارش و ارسال برای نهایی‌سازی</li>
                <li>دریافت پورسانت و درخواست تسویه</li>
            </ol>
        </section>

        <section class="kpa-affiliate-card">
            <h2>شرایط و قوانین</h2>
            <ul class="kpa-affiliate-list">
                <li>تا قبل از تأیید مدیر، امکان ثبت مشتری و سفارش وجود ندارد.</li>
                <li>ثبت مشتری تکراری مجاز نیست و اطلاعات مالک قبلی افشا نمی‌شود.</li>
                <li>تأیید فروش و محاسبه پورسانت فقط توسط مدیر انجام می‌شود.</li>
                <li>تغییر نرخ پورسانت روی سفارش‌های تأییدشده قبلی اثر ندارد.</li>
            </ul>
        </section>

        <section class="kpa-affiliate-card">
            <h2>سؤالات متداول</h2>
            <div class="kpa-affiliate-faq">
                <details open>
                    <summary>پورسانت چه زمانی قابل برداشت است؟</summary>
                    <p>بلافاصله پس از تأیید فروش توسط مدیر، پورسانت به موجودی قابل برداشت کیف پول اضافه می‌شود.</p>
                </details>
                <details>
                    <summary>اگر مشتری قبلاً ثبت شده باشد؟</summary>
                    <p>سیستم ثبت را مسدود می‌کند بدون نمایش اطلاعات هویتی مالک قبلی.</p>
                </details>
                <details>
                    <summary>راهکاران چگونه فروخته می‌شود؟</summary>
                    <p>به‌صورت استعلامی ثبت می‌شود و مبلغ/پورسانت قطعی فقط پس از تأیید مدیر تعیین می‌گردد.</p>
                </details>
            </div>
            <div class="kpa-affiliate-actions" style="margin-top:1.25rem">
                @if ($canApply)
                    <a href="#affiliate-apply" class="kpa-affiliate-btn">ثبت درخواست همکاری</a>
                @elseif (auth()->guest())
                    <a href="{{ route('affiliate.start') }}" class="kpa-affiliate-btn">همین حالا ثبت‌نام کنید</a>
                    <a href="{{ route('affiliate.start', ['to' => 'login']) }}" class="kpa-affiliate-btn kpa-affiliate-btn--ghost">ورود</a>
                @endif
            </div>
        </section>
    </div>
</div>
