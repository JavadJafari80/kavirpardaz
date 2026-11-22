@include('livewire.public.shop.partials.shop-assets')

<div class="kpa-container kps-page">
    <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('home') }}">خانه</a>
        <span class="sep">/</span>
        <a href="{{ route('shop.index') }}">سخت‌افزار</a>
        <span class="sep">/</span>
        <span class="current">پرداخت</span>
    </nav>

    @include('livewire.public.shop.partials.shop-toolbar', ['current' => 'orders'])

    <section class="kpa-hero" style="margin-bottom:1.5rem;padding:2.25rem 1.5rem">
        <span class="kpa-hero-badge"><i class="fas fa-credit-card"></i> پرداخت امن</span>
        <h1>پرداخت سفارش {{ $order->order_number }}</h1>
        <p>پس از تأیید درگاه، موجودی رزرو و سفارش نهایی می‌شود.</p>
    </section>

    <div class="kps-panel" style="max-width:40rem;margin-inline:auto">
        <div class="kps-summary-row is-total" style="border:0;margin:0 0 1rem;padding:0">
            <span>مبلغ قابل پرداخت</span>
            <span>{{ number_format((float) $order->total_amount) }} تومان</span>
        </div>

        <ul style="margin:0 0 1.25rem;padding:0;list-style:none;display:grid;gap:.45rem">
            @foreach ($order->items as $item)
                <li style="display:flex;justify-content:space-between;gap:1rem;padding:.55rem 0;border-bottom:1px solid var(--kpa-border);font-size:.92rem">
                    <span>{{ $item->product_name_snapshot }} × {{ $item->quantity }}</span>
                    <span style="font-weight:700">{{ number_format((float) $item->line_total) }}</span>
                </li>
            @endforeach
        </ul>

        @if ($order->isPayable() && $mayPay)
            <form method="POST" action="{{ route('store.payment.initiate', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}">
                @csrf
                <button type="submit" class="kpa-btn kpa-btn--primary kpa-btn--lg kpa-btn--block">
                    <i class="fas fa-lock"></i> پرداخت آنلاین
                </button>
            </form>
        @elseif ($order->isPayable() && ! $mayPay)
            <div class="kps-flash" style="background:#fff7ed;color:#9a3412">برای پرداخت این سفارش باید با حساب مالک وارد شوید.</div>
            <a href="{{ route('login') }}" class="kpa-btn kpa-btn--primary kpa-btn--block">ورود به حساب</a>
        @else
            <div class="kps-flash ok">این سفارش دیگر قابل پرداخت نیست.</div>
            <a href="{{ route('shop.payment.result', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}" class="kpa-btn kpa-btn--outline kpa-btn--block">
                مشاهده نتیجه
            </a>
        @endif
    </div>
</div>
