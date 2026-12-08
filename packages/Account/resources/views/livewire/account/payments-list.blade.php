<!--acc-root-->
<div>
@php use App\Helpers\FormatHelper; @endphp

@include('livewire.account.partials.page-head', [
    'title' => 'پرداخت‌ها و تراکنش‌ها',
    'subtitle' => 'همه تراکنش‌های شما — قابل تفکیک بین خرید نرم‌افزار و جلسه مشاوره',
])

<div class="acc-card">
    <div class="acc-filter-grid acc-filter-grid--3" style="grid-template-columns:1fr 1fr;">
        <div>
            <label style="display:block;font-size:10.5px;color:#454C59;margin-bottom:5px;text-align:right;">وضعیت تراکنش</label>
            <select class="acc-input" wire:model="statusFilter">
                <option value="">همه</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display:block;font-size:10.5px;color:#454C59;margin-bottom:5px;text-align:right;">نوع</label>
            <select class="acc-input" wire:model="kindFilter">
                <option value="">همه</option>
                @foreach($kindLabels as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="acc-table-wrap">
        @if($payments->isEmpty())
            <div class="acc-empty">
                <i class="far fa-credit-card"></i>
                <span>تراکنشی یافت نشد.</span>
            </div>
        @else
            <table class="acc-table">
                <thead>
                <tr><th>شماره تراکنش</th><th>نوع</th><th>سفارش/رزرو</th><th>مبلغ</th><th>تاریخ</th><th>روش</th><th>وضعیت</th><th>پیگیری درگاه</th></tr>
                </thead>
                <tbody>
                @foreach($payments as $payment)
                    @php
                        $badgeMap = ['success' => 'acc-badge--success', 'failed' => 'acc-badge--danger', 'pending' => 'acc-badge--warning', 'cancelled' => 'acc-badge--neutral', 'refunded' => 'acc-badge--neutral'];
                    @endphp
                    <tr>
                        <td style="direction:ltr;text-align:right;font-size:10.5px;color:#454C59;">{{ $payment->transaction_reference }}</td>
                        <td><span class="acc-badge {{ $payment->order?->source === 'consultation' ? 'acc-badge--gold' : 'acc-badge--info' }}">{{ $kindLabels[$payment->order?->source] ?? 'خرید' }}</span></td>
                        <td style="direction:ltr;text-align:right;">
                            @if($payment->order)
                                <a href="{{ route('account.orders.show', $payment->order) }}" class="acc-link" style="font-size:11px;">{{ $payment->order->order_number }}</a>
                            @else — @endif
                        </td>
                        <td><span class="acc-num">{{ FormatHelper::faMoney($payment->amount) }}</span></td>
                        <td style="white-space:nowrap;">{{ FormatHelper::faDate($payment->created_at) }}</td>
                        <td>{{ $payment->gateway === 'sandbox' ? 'آزمایشی' : 'درگاه سداد' }}</td>
                        <td><span class="acc-badge {{ $badgeMap[$payment->status] ?? 'acc-badge--neutral' }}">{{ $statuses[$payment->status] ?? $payment->status }}</span></td>
                        <td style="direction:ltr;text-align:right;font-size:10.5px;color:#454C59;">{{ $payment->gateway_transaction_id ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div style="padding:12px 18px;">
        {{ $payments->links('vendor.pagination.kpa') }}
    </div>
</div>

</div>
