@include('livewire.public.shop.partials.shop-assets')

<div class="kpa-container kps-page">
    <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('home') }}">خانه</a>
        <span class="sep">/</span>
        <a href="{{ route('shop.index') }}">سخت‌افزار</a>
        <span class="sep">/</span>
        <a href="{{ route('shop.cart') }}">سبد خرید</a>
        <span class="sep">/</span>
        <span class="current">تسویه حساب</span>
    </nav>

    @include('livewire.public.shop.partials.shop-toolbar', ['current' => 'cart'])

    <section class="kpa-hero" style="margin-bottom:1.5rem;padding:2.25rem 1.5rem">
        <span class="kpa-hero-badge"><i class="fas fa-file-invoice-dollar"></i> تسویه حساب</span>
        <h1>ثبت سفارش سخت‌افزار</h1>
        <p>اطلاعات خریدار و ارسال را وارد کنید؛ مبلغ نهایی پس از اعمال ارسال و کوپن محاسبه می‌شود.</p>
    </section>

    @if (session('success'))
        <div class="kps-flash ok">{{ session('success') }}</div>
    @endif
    @foreach ($errors->all() as $error)
        <div class="kps-flash err">{{ $error }}</div>
    @endforeach

    <div class="kps-checkout">
        <div class="kps-panel">
            <h2 class="kps-panel__title">اطلاعات خریدار و ارسال</h2>
            <div class="kps-form-grid">
                <div class="kps-field">
                    <label>نام و نام خانوادگی <span style="color:var(--kpa-danger)">*</span></label>
                    <input class="kpa-input" wire:model="name" placeholder="مثلاً علی رضایی">
                </div>
                <div class="kps-field">
                    <label>موبایل <span style="color:var(--kpa-danger)">*</span></label>
                    <input class="kpa-input" wire:model="mobile" placeholder="09xxxxxxxxx" dir="ltr">
                </div>
                <div class="kps-field">
                    <label>شرکت (اختیاری)</label>
                    <input class="kpa-input" wire:model="company">
                </div>
                <div class="kps-field">
                    <label>کد ملی (اختیاری)</label>
                    <input class="kpa-input" wire:model="nationalId" dir="ltr">
                </div>
                <div class="kps-field">
                    <label>استان</label>
                    <input class="kpa-input" wire:model="province">
                </div>
                <div class="kps-field">
                    <label>شهر</label>
                    <input class="kpa-input" wire:model="city">
                </div>
                <div class="kps-field">
                    <label>کد پستی</label>
                    <input class="kpa-input" wire:model="postalCode" dir="ltr">
                </div>
                <div class="kps-field kps-span-2">
                    <label>آدرس کامل</label>
                    <textarea class="kpa-input" wire:model="addressLine" rows="3"></textarea>
                </div>
                <div class="kps-field kps-span-2">
                    <label>روش ارسال</label>
                    <select class="kpa-input" wire:model.live="shippingMethodId">
                        <option value="">انتخاب کنید</option>
                        @foreach ($methods as $m)
                            <option value="{{ $m->id }}">{{ $m->name }} — {{ number_format((float) $m->base_price) }} تومان</option>
                        @endforeach
                    </select>
                </div>
                <div class="kps-field kps-span-2" style="display:flex;gap:.5rem;align-items:end">
                    <div style="flex:1">
                        <label>کد تخفیف</label>
                        <input class="kpa-input" wire:model="couponCode" placeholder="در صورت وجود" dir="ltr">
                    </div>
                    <button type="button" class="kpa-btn kpa-btn--outline" wire:click="applyCoupon">اعمال</button>
                </div>
            </div>

            <div style="margin-top:1.15rem">
                <button type="button" class="kpa-btn kpa-btn--primary kpa-btn--lg" wire:click="submit" wire:loading.attr="disabled">
                    <i class="fas fa-lock"></i> ثبت سفارش و پرداخت
                </button>
            </div>
        </div>

        <aside class="kps-panel" style="height:fit-content;position:sticky;top:5.5rem">
            <h2 class="kps-panel__title">خلاصه سفارش</h2>
            <div class="kps-summary-row"><span>جمع اقلام</span><span>{{ number_format((float) $totals['subtotal']) }}</span></div>
            <div class="kps-summary-row"><span>تخفیف</span><span>{{ number_format((float) $discountPreview) }}</span></div>
            <div class="kps-summary-row"><span>ارسال</span><span>{{ number_format((float) $shippingPreview) }}</span></div>
            <div class="kps-summary-row is-total"><span>قابل پرداخت</span><span>{{ number_format((float) $payable) }} تومان</span></div>
            <a href="{{ route('shop.cart') }}" class="kpa-btn kpa-btn--ghost kpa-btn--sm" style="margin-top:1rem;width:100%">
                بازگشت به سبد
            </a>
        </aside>
    </div>
</div>
