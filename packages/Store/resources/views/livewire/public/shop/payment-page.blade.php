@include('livewire.public.shop.partials.shop-assets')

@php
    $issuesByItem = collect($stockIssues)->keyBy('item_id');
@endphp

<div class="kpa-page" dir="rtl">
    <x-public.ui.page-hero
        eyebrow="پرداخت امن"
        :title="'پرداخت سفارش '.$order->order_number"
        lead="موجودی و قیمت، پیش از رفتن به درگاه و دوباره هنگام تأیید بانک، از روی اطلاعات سرور بررسی می‌شود."
    />

    <div class="kpa-container kps-page">
    <nav class="kpa-breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('home') }}">خانه</a>
        <span class="sep">/</span>
        <a href="{{ route('shop.index') }}">سخت‌افزار</a>
        <span class="sep">/</span>
        <span class="current">پرداخت</span>
    </nav>

    @include('livewire.public.shop.partials.shop-toolbar', ['current' => 'orders'])

    <div class="kps-panel" style="max-width:42rem;margin-inline:auto" dir="rtl">
        @foreach ($errors->get('stock') as $error)
            <div class="kps-flash err" dir="rtl" style="text-align:right">{{ $error }}</div>
        @endforeach
        @error('quantity')
            <div class="kps-flash err" dir="rtl" style="text-align:right">{{ $message }}</div>
        @enderror

        <div class="kps-summary-row is-total" style="border:0;margin:0 0 1rem;padding:0">
            <span>مبلغ قابل پرداخت</span>
            <span>{{ number_format((float) $order->total_amount) }} تومان</span>
        </div>

        @if ($order->discount_amount > 0 || $order->shipping_amount > 0 || $order->tax_amount > 0)
            <div style="display:grid;gap:.25rem;margin:0 0 1rem;font-size:.88rem;color:var(--kps-muted)">
                <div style="display:flex;justify-content:space-between"><span>جمع کالا</span><span>{{ number_format((float) $order->subtotal) }} تومان</span></div>
                @if ($order->discount_amount > 0)
                    <div style="display:flex;justify-content:space-between"><span>تخفیف</span><span>{{ number_format((float) $order->discount_amount) }} تومان</span></div>
                @endif
                @if ($order->shipping_amount > 0)
                    <div style="display:flex;justify-content:space-between"><span>ارسال</span><span>{{ number_format((float) $order->shipping_amount) }} تومان</span></div>
                @endif
                @if ($order->tax_amount > 0)
                    <div style="display:flex;justify-content:space-between"><span>مالیات</span><span>{{ number_format((float) $order->tax_amount) }} تومان</span></div>
                @endif
            </div>
        @endif

        <ul style="margin:0 0 1.25rem;padding:0;list-style:none;display:grid;gap:.45rem">
            @foreach ($order->items as $item)
                <li style="display:flex;justify-content:space-between;gap:1rem;padding:.55rem 0;border-bottom:1px solid var(--kpa-border);font-size:.92rem">
                    <span>{{ $item->product_name_snapshot }} × {{ $item->quantity }}</span>
                    <span style="font-weight:700">{{ number_format((float) $item->line_total) }}</span>
                </li>
            @endforeach
        </ul>

        @if ($priceReview)
            <div class="kps-flash" dir="rtl" style="text-align:right;background:#fff7ed;color:#9a3412;margin-bottom:1rem">
                <p style="margin:0 0 .75rem;font-weight:700">قیمت برخی از محصولات سفارش شما تغییر کرده است. مبلغ سفارش بر اساس قیمت‌های جدید به‌روزرسانی شده است. آیا همچنان مایل به ادامه پرداخت هستید؟</p>
                @if (! empty($priceReview['changes']))
                    <ul style="margin:0;padding:0 1rem 0 0;display:grid;gap:.45rem">
                        @foreach ($priceReview['changes'] as $change)
                            @php
                                $delta = (float) ($change['delta'] ?? 0);
                            @endphp
                            <li>
                                <strong>{{ $change['name'] ?? 'محصول' }}</strong>
                                — قیمت قبلی {{ number_format((float) ($change['old_unit'] ?? 0)) }} تومان،
                                قیمت جدید {{ number_format((float) ($change['new_unit'] ?? 0)) }} تومان،
                                @if ($delta > 0)
                                    افزایش {{ number_format($delta) }} تومان برای هر عدد
                                @elseif ($delta < 0)
                                    کاهش {{ number_format(abs($delta)) }} تومان برای هر عدد
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                <p style="margin:.75rem 0 0">
                    مبلغ قبلی سفارش: {{ number_format((float) ($priceReview['previous_total'] ?? 0)) }} تومان
                    — مبلغ نهایی جدید: <strong>{{ number_format((float) ($priceReview['new_total'] ?? $order->total_amount)) }} تومان</strong>
                </p>
            </div>
        @endif

        @if ($stockIssues !== [])
            <div class="kps-flash err" dir="rtl" style="text-align:right">
                @foreach ($stockIssues as $issue)
                    <p style="margin:.35rem 0">{{ $issue['message'] }}</p>
                @endforeach
                <p style="margin:.75rem 0 0">سفارش حذف نشده است. تعداد را اصلاح کنید یا به فروشگاه برگردید.</p>
            </div>
            <div style="display:grid;gap:.75rem;margin-top:.75rem">
                @foreach ($order->items as $item)
                    @php $issue = $issuesByItem->get($item->id); @endphp
                    @if ($issue)
                        <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
                            @if ((int) $issue['on_hand'] > 0)
                                <label for="qty-{{ $item->id }}">تعداد {{ $item->product_name_snapshot }}</label>
                                <input id="qty-{{ $item->id }}" type="number" min="1" max="{{ (int) $issue['on_hand'] }}" wire:model="quantities.{{ $item->id }}" style="width:5rem">
                                <button type="button" class="kpa-btn kpa-btn--outline" wire:click="saveQuantity({{ $item->id }})">اصلاح تعداد</button>
                            @elseif ($order->items->count() > 1)
                                <button type="button" class="kpa-btn kpa-btn--outline" wire:click="removeItem({{ $item->id }})">حذف {{ $item->product_name_snapshot }} از سفارش</button>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.75rem">
                <a class="kpa-btn kpa-btn--outline" href="{{ route('shop.cart') }}">بازگشت به سبد خرید</a>
                <a class="kpa-btn kpa-btn--ghost" href="{{ route('shop.index') }}">بازگشت به فروشگاه</a>
            </div>
        @elseif ($priceReview && $order->isPayable() && $mayPay)
            <form method="POST" action="{{ route('store.payment.initiate', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}">
                @csrf
                <input type="hidden" name="price_ack" value="{{ $priceReview['token'] ?? '' }}">
                <button type="submit" class="kpa-btn kpa-btn--primary kpa-btn--lg kpa-btn--block">
                    تأیید قیمت جدید و ادامه پرداخت
                </button>
            </form>
            <p dir="rtl" style="margin:.75rem 0 0;color:var(--kps-muted);font-size:.9rem">اگر مایل به ادامه نیستید، از پرداخت صرف‌نظر کنید. مبلغ جدید در سفارش ذخیره شده و سفارشی حذف نمی‌شود.</p>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.75rem">
                <a class="kpa-btn kpa-btn--ghost" href="{{ route('shop.index') }}">انصراف و بازگشت به فروشگاه</a>
            </div>
        @elseif ($order->isPayable() && $mayPay)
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
</div>
