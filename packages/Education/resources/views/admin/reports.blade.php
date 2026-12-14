@php use App\Helpers\FormatHelper; @endphp
<div class="kp-dash">
    @section('title', 'گزارش فروش آموزش')
    @include('education::admin.partials.page-header', [
        'title' => 'گزارش فروش آموزش',
        'subtitle' => 'سفارش‌های آموزش و دسترسی‌هایی که از خرید نرم‌افزار صادر شده‌اند',
    ])

    <div class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div class="kp-panel__title"><i class="fas fa-filter"></i> فیلتر</div>
            <div class="kp-metric__value" style="font-size:16px;">{{ FormatHelper::faMoney($revenue) }} <small>پرداخت‌شده</small></div>
        </header>
        <div class="kp-panel__body">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="form-label">از تاریخ</label>
                    <x-jalali-picker class="input-kp" wire:model.live="from" />
                </div>
                <div>
                    <label class="form-label">تا تاریخ</label>
                    <x-jalali-picker class="input-kp" wire:model.live="to" />
                </div>
                <div>
                    <label class="form-label">وضعیت پرداخت</label>
                    <select class="input-kp select-kp" wire:model.live="status">
                        <option value="">همه</option>
                        <option value="paid">پرداخت‌شده</option>
                        <option value="unpaid">نپرداخت</option>
                        <option value="failed">ناموفق</option>
                        <option value="refunded">بازپرداخت</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">شناسه کاربر</label>
                    <input class="input-kp text-right" type="number" wire:model.live="userId" placeholder="همه کاربران">
                </div>
            </div>
        </div>
        <nav class="kp-tabs" aria-label="نوع گزارش">
            <button type="button" wire:click="$set('section', 'orders')" class="{{ $section === 'orders' ? 'is-active' : '' }}">سفارش‌های آموزش</button>
            <button type="button" wire:click="$set('section', 'software')" class="{{ $section === 'software' ? 'is-active' : '' }}">دسترسی خرید نرم‌افزار</button>
        </nav>

        @if ($section === 'software')
            @if ($software->isEmpty())
                <div class="kp-mini-empty"><i class="fas fa-link"></i><span>دسترسی ناشی از خرید نرم‌افزار در این فیلتر نیست.</span></div>
            @else
                <div style="overflow-x:auto;">
                    <table class="kp-today-table">
                        <thead><tr><th>کاربر</th><th>ماژول آموزشی</th><th>سفارش</th><th>وضعیت</th></tr></thead>
                        <tbody>
                            @foreach ($software as $grant)
                                <tr>
                                    <td style="font-weight:600;">{{ $grant->user?->name ?? '—' }}</td>
                                    <td>#{{ FormatHelper::faNum($grant->subject_id) }}</td>
                                    <td>{{ $grant->source_order_id ? FormatHelper::faNum($grant->source_order_id) : '—' }}</td>
                                    <td><span class="badge-kp {{ $grant->isActive() ? 'badge-kp-success' : 'badge-kp-neutral' }}">{{ $grant->isActive() ? 'فعال' : 'غیرفعال' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="kp-panel__body" style="padding-top:12px;">{{ $software->links() }}</div>
            @endif
        @else
            @if ($orders->isEmpty())
                <div class="kp-mini-empty"><i class="far fa-file-lines"></i><span>سفارشی با این فیلتر پیدا نشد.</span></div>
            @else
                <div style="overflow-x:auto;">
                    <table class="kp-today-table">
                        <thead><tr><th>سفارش</th><th>خریدار</th><th>موضوع</th><th>مبلغ</th><th>پرداخت</th></tr></thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php
                                    $badge = match ($order->payment_status) {
                                        'paid' => 'badge-kp-success',
                                        'failed', 'refunded' => 'badge-kp-neutral',
                                        default => 'badge-kp-warning',
                                    };
                                @endphp
                                <tr>
                                    <td><span class="kp-order-link">{{ $order->order_number }}</span></td>
                                    <td style="font-weight:600;">{{ $order->buyer_name }}</td>
                                    <td><span class="kp-product-cell-dash">{{ $order->snapshot['title'] ?? '—' }}</span></td>
                                    <td><span class="kp-cell-num">{{ FormatHelper::faMoney($order->total_amount) }}</span></td>
                                    <td><span class="badge-kp {{ $badge }}">{{ $order->paymentStatusLabel() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="kp-panel__body" style="padding-top:12px;">{{ $orders->links() }}</div>
            @endif
        @endif
    </div>
</div>
