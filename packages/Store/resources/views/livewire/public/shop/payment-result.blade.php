@include('livewire.public.shop.partials.shop-assets')

@php
    $paid = $order->payment_status === \Packages\Store\Models\StoreOrder::PAYMENT_PAID;
@endphp

<div class="kpa-page">
    <x-public.ui.page-hero
        eyebrow="نتیجه سفارش"
        :title="'سفارش '.$order->order_number"
        :lead="$order->status === \Packages\Store\Models\StoreOrder::STATUS_STOCK_CONFLICT ? 'پرداخت ثبت شد، اما کالا قابل تأمین نبود.' : ($paid ? 'پرداخت با موفقیت انجام شد.' : 'در انتظار تکمیل پرداخت یا تأیید سفارش.')"
    />

    <div class="kpa-container kps-page">
    <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('home') }}">خانه</a>
        <span class="sep">/</span>
        <a href="{{ route('shop.index') }}">سخت‌افزار</a>
        <span class="sep">/</span>
        <span class="current">نتیجه سفارش</span>
    </nav>

    @include('livewire.public.shop.partials.shop-toolbar', ['current' => 'orders'])

    @foreach ($errors->all() as $error)
        <div class="kps-flash err">{{ $error }}</div>
    @endforeach

    <div class="kps-panel" style="max-width:42rem;margin-inline:auto;text-align:center">
        <div style="width:4rem;height:4rem;border-radius:9999px;display:grid;place-items:center;margin:0 auto 1rem;background:{{ $paid ? 'var(--kps-primary-soft)' : 'var(--kps-gold-soft)' }};color:{{ $paid ? 'var(--kps-primary)' : 'var(--kps-gold-deep)' }};font-size:1.5rem">
            <i class="fas {{ $paid ? 'fa-check' : 'fa-clock' }}"></i>
        </div>
        <h2 style="font-size:1.45rem;font-weight:800;margin:0 0 .75rem">جزئیات وضعیت</h2>
        <p style="color:var(--kps-muted);margin:0 0 1.25rem;line-height:1.8">
            وضعیت سفارش: <strong style="color:var(--kps-text)">{{ $order->statusLabel() }}</strong><br>
            وضعیت پرداخت: <strong style="color:var(--kps-text)">{{ $order->paymentStatusLabel() }}</strong><br>
            مبلغ: <strong style="color:var(--kps-primary)">{{ number_format((float) $order->total_amount) }} تومان</strong>
        </p>

        @if ($order->status === \Packages\Store\Models\StoreOrder::STATUS_STOCK_CONFLICT)
            <div class="kps-flash err" dir="rtl" style="text-align:right;margin-bottom:1rem">
                @foreach ($order->fulfillmentIssues() as $reason)
                    <p style="margin:.35rem 0">{{ $reason }}</p>
                @endforeach
            </div>
        @endif

        <div style="display:flex;gap:.65rem;justify-content:center;flex-wrap:wrap">
            @if ($order->isPayable())
                <a class="kpa-btn kpa-btn--primary" href="{{ route('shop.payment.show', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}">
                    تلاش مجدد پرداخت
                </a>
            @endif
            @auth
                <a class="kpa-btn kpa-btn--outline" href="{{ route('account.store-orders') }}">سفارش‌های من</a>
            @endauth
            <a class="kpa-btn kpa-btn--ghost" href="{{ route('shop.index') }}">بازگشت به سخت‌افزار</a>
        </div>
    </div>
    </div>
</div>
