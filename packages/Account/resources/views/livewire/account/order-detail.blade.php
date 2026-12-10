<!--acc-root-->
<div>
@php
    use App\Helpers\FormatHelper;
    use Packages\Sales\Models\Order;

    $badgeMap = [
        'pending_payment' => ['acc-badge--warning', 'fas fa-hourglass-half'],
        'paid' => ['acc-badge--success', 'fas fa-circle-check'],
        'processing' => ['acc-badge--info', 'fas fa-spinner'],
        'completed' => ['acc-badge--success', 'fas fa-circle-check'],
        'cancelled' => ['acc-badge--danger', 'fas fa-ban'],
        'refunded' => ['acc-badge--neutral', 'fas fa-rotate-left'],
    ];
    [$badge, $icon] = $badgeMap[$order->status] ?? ['acc-badge--neutral', 'fas fa-circle-question'];

    $headActions = '<a href="'.route('account.orders').'" class="acc-btn acc-btn--ghost"><i class="fas fa-arrow-right"></i> بازگشت</a>';
    if ($order->isPayable() && $order->tracking_code) {
        $headActions .= '<a href="'.route('checkout.payment', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]).'" class="acc-btn acc-btn--gold"><i class="fas fa-credit-card"></i> تکمیل پرداخت</a>';
    }
@endphp

@include('livewire.account.partials.page-head', [
    'title' => 'سفارش '.$order->order_number,
    'subtitle' => 'ثبت‌شده در '.FormatHelper::faDate($order->created_at).' — اطلاعات بر اساس Snapshot هنگام ثبت',
    'actions' => $headActions,
])

@if (session()->has('account_success'))
    <div class="acc-alert acc-alert--success"><i class="fas fa-circle-check"></i> {{ session('account_success') }}</div>
@endif

<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:14px;">

    <div style="display:flex;flex-direction:column;gap:14px;">
        {{-- اقلام سفارش --}}
        <div class="acc-card">
            <div style="padding:14px 18px 8px;font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px;"><i class="fas fa-box" style="color:#076E57;"></i> اقلام سفارش و پیکربندی</div>
            <div class="acc-table-wrap" style="padding:0 0 6px;">
                <table class="acc-table">
                    <thead><tr><th>محصول</th><th>تعداد</th><th>قیمت واحد</th><th>تخفیف %</th><th>مبلغ تخفیف</th><th>جمع ردیف</th></tr></thead>
                    <tbody>
                    @forelse($order->items as $item)
                        <tr>
                            <td><span style="font-weight:600;font-size:12px;">{{ $item->product_name_snapshot }}</span>@if($item->sku_snapshot)<span style="display:block;font-size:10px;color:#454C59;direction:ltr;text-align:right;">SKU: {{ $item->sku_snapshot }}</span>@endif</td>
                            <td>{{ FormatHelper::faNum($item->quantity) }}</td>
                            <td><span class="acc-num">{{ FormatHelper::faMoney($item->unit_price) }}</span></td>
                            <td>{{ FormatHelper::faNum((int) ($item->discount_percent ?? 0)) }}٪</td>
                            <td><span class="acc-num">{{ FormatHelper::faMoney($item->discount_amount ?? 0) }}</span></td>
                            <td><span class="acc-num">{{ FormatHelper::faMoney($item->line_total) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="color:#454C59;">ردیفی ثبت نشده است.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- تراکنش‌ها --}}
        <div class="acc-card">
            <div style="padding:14px 18px 8px;font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px;"><i class="fas fa-credit-card" style="color:#076E57;"></i> تراکنش‌های سفارش</div>
            <div class="acc-table-wrap" style="padding:0 0 6px;">
                <table class="acc-table">
                    <thead><tr><th>شماره تراکنش</th><th>مبلغ</th><th>تاریخ</th><th>درگاه</th><th>وضعیت</th><th>پیگیری درگاه</th></tr></thead>
                    <tbody>
                    @forelse($order->payments as $payment)
                        <tr>
                            <td style="direction:ltr;text-align:right;font-size:10.5px;color:#454C59;">{{ $payment->transaction_reference }}</td>
                            <td><span class="acc-num">{{ FormatHelper::faMoney($payment->amount) }}</span></td>
                            <td style="white-space:nowrap;">{{ FormatHelper::faDate($payment->created_at) }}</td>
                            <td>{{ $payment->gateway === 'sandbox' ? 'آزمایشی' : 'سداد' }}</td>
                            <td><span class="acc-badge {{ ['success' => 'acc-badge--success', 'failed' => 'acc-badge--danger', 'pending' => 'acc-badge--warning', 'cancelled' => 'acc-badge--neutral', 'refunded' => 'acc-badge--neutral'][$payment->status] ?? 'acc-badge--neutral' }}">{{ \App\Models\Payment::STATUSES[$payment->status] ?? $payment->status }}</span></td>
                            <td style="direction:ltr;text-align:right;font-size:10.5px;color:#454C59;">{{ $payment->gateway_transaction_id ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="color:#454C59;">تراکنشی برای این سفارش ثبت نشده است.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:14px;">
        {{-- وضعیت --}}
        <div class="acc-card" style="padding:16px 18px;">
            <div style="display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:12px;color:#454C59;">وضعیت سفارش</span>
                <span class="acc-badge {{ $badge }}" style="font-size:12px;padding:6px 14px;"><i class="{{ $icon }}"></i> {{ \Packages\Sales\Models\Order::STATUSES[$order->status] ?? $order->status }}</span>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:12px;">
                <span style="font-size:12px;color:#454C59;">وضعیت پرداخت</span>
                <span class="acc-badge {{ ['paid' => 'acc-badge--success', 'unpaid' => 'acc-badge--warning', 'processing' => 'acc-badge--info', 'failed' => 'acc-badge--danger', 'refunded' => 'acc-badge--neutral'][$order->payment_status] ?? 'acc-badge--neutral' }}">{{ \Packages\Sales\Models\Order::PAYMENT_STATUSES[$order->payment_status] ?? $order->payment_status }}</span>
            </div>
        </div>

        {{-- خلاصه قیمت --}}
        <div class="acc-card" style="padding:16px 18px;">
            <div style="font-size:13px;font-weight:800;margin-bottom:10px;display:flex;align-items:center;gap:8px;"><i class="fas fa-receipt" style="color:#076E57;"></i> خلاصه قیمت</div>
            <div style="display:flex;justify-content:space-between;padding:7px 0;font-size:12px;"><span style="color:#454C59;">جمع اقلام</span><span class="acc-num">{{ FormatHelper::faMoney($order->subtotal) }}</span></div>
            <div style="display:flex;justify-content:space-between;padding:7px 0;font-size:12px;"><span style="color:#454C59;">تخفیف</span><span class="acc-num">-{{ FormatHelper::faMoney($order->discount_amount) }}</span></div>
            <div style="display:flex;justify-content:space-between;padding:7px 0;font-size:12px;"><span style="color:#454C59;">مالیات</span><span class="acc-num">{{ FormatHelper::faMoney($order->tax_amount) }}</span></div>
            <div style="display:flex;justify-content:space-between;padding:10px 12px;margin-top:8px;background:#042530;color:#fff;border-radius:9px;font-size:13px;">
                <span style="color:rgba(255,255,255,.75);">مبلغ کل</span><b class="acc-num">{{ FormatHelper::faMoney($order->total_amount) }}</b>
            </div>
            <div style="display:flex;justify-content:space-between;padding:8px 0 0;font-size:12px;"><span style="color:#454C59;">پرداخت‌شده</span><span class="acc-num" style="color:#267152;">{{ FormatHelper::faMoney($order->paid_amount) }}</span></div>
        </div>

        {{-- اطلاعات خریدار --}}
        <div class="acc-card" style="padding:16px 18px;">
            <div style="font-size:13px;font-weight:800;margin-bottom:10px;display:flex;align-items:center;gap:8px;"><i class="far fa-user" style="color:#076E57;"></i> اطلاعات خریدار</div>
            <div style="font-size:12px;line-height:2.2;color:#13141C;">
                <div><span style="color:#454C59;">نام:</span> {{ $order->buyer_name ?: ($order->customer?->full_name ?? '—') }}</div>
                <div><span style="color:#454C59;">موبایل:</span> <span style="direction:ltr;display:inline-block;">{{ FormatHelper::faNum($order->buyer_mobile ?: ($order->customer?->mobile ?? '')) }}</span></div>
                @if($order->buyer_company || $order->customer?->company_name)
                    <div><span style="color:#454C59;">شرکت:</span> {{ $order->buyer_company ?: $order->customer?->company_name }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

<style>
    @media (max-width: 991.98px) {
        [style*="grid-template-columns:1.4fr 1fr"] { grid-template-columns:1fr !important; }
    }
</style>

</div>
