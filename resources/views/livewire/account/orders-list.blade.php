<!--acc-root-->
<div>
@php use App\Helpers\FormatHelper; @endphp

@include('livewire.account.partials.page-head', [
    'title' => 'سفارش‌های من',
    'subtitle' => 'همه سفارش‌های شما با وضعیت و جزئیات کامل — بر اساس Snapshot ثبت‌شده',
])

@if (session()->has('account_success'))
    <div class="acc-alert acc-alert--success"><i class="fas fa-circle-check"></i> {{ session('account_success') }}</div>
@endif

{{-- اتصال سفارش مهمان --}}
<div class="acc-card" style="margin-bottom:14px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:13px 18px;flex-wrap:wrap;">
        <div style="font-size:12.5px;color:#454C59;display:flex;align-items:center;gap:9px;">
            <i class="fas fa-link" style="color:#93B029;"></i>
            سفارشی به‌صورت مهمان ثبت کرده‌اید؟ با شماره سفارش و کد رهگیری آن را به حساب خود متصل کنید.
        </div>
        <button type="button" wire:click="toggleClaim" class="acc-btn acc-btn--ghost" style="padding:7px 14px;">{{ $showClaim ? 'بستن' : 'اتصال سفارش' }}</button>
    </div>
    @if($showClaim)
        <form wire:submit.prevent="submitClaim" style="display:grid;grid-template-columns:1fr 1fr auto;gap:10px;padding:0 18px 16px;">
            <div class="acc-field">
                <input type="text" class="acc-input" wire:model="claim_number" placeholder="شماره سفارش (مثلاً O-20261115-ABC123)" style="direction:ltr;">
            </div>
            <div class="acc-field">
                <input type="text" class="acc-input" wire:model="claim_tracking" placeholder="کد رهگیری سفارش" style="direction:ltr;">
            </div>
            <button type="submit" class="acc-btn acc-btn--primary">اتصال</button>
        </form>
    @endif
    @error('claim') <div style="padding:0 18px 14px;"><p class="acc-error-text">{{ $message }}</p></div> @enderror
</div>

<div class="acc-card">
    {{-- فیلترها --}}
    <div style="display:grid;grid-template-columns:1.2fr 1fr 1fr 1fr;gap:10px;padding:14px 18px;border-bottom:1px solid #EFF2EF;">
        <div>
            <label style="display:block;font-size:10.5px;color:#454C59;margin-bottom:5px;">جستجو</label>
            <input type="text" class="acc-input" wire:model.live.debounce.400ms="search" placeholder="شماره سفارش…">
        </div>
        <div>
            <label style="display:block;font-size:10.5px;color:#454C59;margin-bottom:5px;">منبع</label>
            <select class="acc-input" wire:model.live="sourceFilter">
                <option value="">همه</option>
                @foreach($sources as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display:block;font-size:10.5px;color:#454C59;margin-bottom:5px;">وضعیت سفارش</label>
            <select class="acc-input" wire:model="statusFilter">
                <option value="">همه</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display:block;font-size:10.5px;color:#454C59;margin-bottom:5px;">وضعیت پرداخت</label>
            <select class="acc-input" wire:model="paymentFilter">
                <option value="">همه</option>
                @foreach($paymentStatuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

        <div style="display:grid;place-items:center;padding:18px;color:#076E57;font-size:12px;"><i class="fas fa-spinner fa-spin" style="margin-inline-end:8px;"></i> در حال بارگذاری…</div>

    <div class="acc-table-wrap">
        @if($orders->isEmpty())
            <div class="acc-empty">
                <i class="fas fa-cart-shopping"></i>
                <span>@if($search !== '' || $statusFilter !== '' || $paymentFilter !== '') سفارشی با این فیلترها یافت نشد. @else هنوز سفارشی ثبت نکرده‌اید. @endif</span>
                <a href="{{ route('home') }}" class="acc-btn acc-btn--primary" style="margin-top:4px;"><i class="fas fa-store"></i> مشاهده محصولات</a>
            </div>
        @else
            <table class="acc-table">
                <thead>
                <tr>
                    <th>شماره سفارش</th>
                    <th>محصول</th>
                    <th>مبلغ کل</th>
                    <th>پرداخت‌شده</th>
                    <th>تاریخ</th>
                    <th>وضعیت سفارش</th>
                    <th>وضعیت پرداخت</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @foreach($orders as $order)
                    @php
                        $map = [
                            'pending_payment' => ['acc-badge--warning', 'fas fa-hourglass-half'],
                            'paid' => ['acc-badge--success', 'fas fa-circle-check'],
                            'processing' => ['acc-badge--info', 'fas fa-spinner'],
                            'completed' => ['acc-badge--success', 'fas fa-circle-check'],
                            'cancelled' => ['acc-badge--danger', 'fas fa-ban'],
                            'refunded' => ['acc-badge--neutral', 'fas fa-rotate-left'],
                        ];
                        [$badge, $icon] = $map[$order->status] ?? ['acc-badge--neutral', 'fas fa-circle-question'];
                        $pMap = [
                            'paid' => 'acc-badge--success', 'unpaid' => 'acc-badge--warning',
                            'processing' => 'acc-badge--info', 'failed' => 'acc-badge--danger',
                            'refunded' => 'acc-badge--neutral',
                        ];
                    @endphp
                    <tr>
                        <td><a href="{{ route('account.orders.show', $order) }}" class="acc-link" style="direction:ltr;display:inline-block;font-size:11.5px;">{{ $order->order_number }}</a></td>
                        <td><span style="font-size:11.5px;">{{ \Illuminate\Support\Str::limit($order->items->pluck('product_name_snapshot')->implode('، ') ?: '—', 34) }}</span></td>
                        <td><span class="acc-num">{{ FormatHelper::faMoney($order->total_amount) }}</span></td>
                        <td><span class="acc-num">{{ FormatHelper::faMoney($order->paid_amount) }}</span></td>
                        <td style="white-space:nowrap;">{{ FormatHelper::faDate($order->created_at) }}</td>
                        <td><span class="acc-badge {{ $badge }}"><i class="{{ $icon }}" style="font-size:9px;"></i> {{ $statuses[$order->status] ?? $order->status }}</span></td>
                        <td><span class="acc-badge {{ $pMap[$order->payment_status] ?? 'acc-badge--neutral' }}">{{ $paymentStatuses[$order->payment_status] ?? $order->payment_status }}</span></td>
                        <td><a href="{{ route('account.orders.show', $order) }}" class="acc-icon-btn" title="جزئیات"><i class="far fa-eye"></i></a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            <div class="kpa-app-acc-cards md:hidden">
                @foreach($orders as $order)
                    @php
                        $map = [
                            'pending_payment' => ['acc-badge--warning', 'fas fa-hourglass-half'],
                            'paid' => ['acc-badge--success', 'fas fa-circle-check'],
                            'processing' => ['acc-badge--info', 'fas fa-spinner'],
                            'completed' => ['acc-badge--success', 'fas fa-circle-check'],
                            'cancelled' => ['acc-badge--danger', 'fas fa-ban'],
                            'refunded' => ['acc-badge--neutral', 'fas fa-rotate-left'],
                        ];
                        [$badge, $icon] = $map[$order->status] ?? ['acc-badge--neutral', 'fas fa-circle-question'];
                    @endphp
                    <a href="{{ route('account.orders.show', $order) }}" class="kpa-app-acc-card">
                        <div class="kpa-app-acc-card__top">
                            <strong dir="ltr">{{ $order->order_number }}</strong>
                            <span class="acc-badge {{ $badge }}"><i class="{{ $icon }}" style="font-size:9px;"></i> {{ $statuses[$order->status] ?? $order->status }}</span>
                        </div>
                        <div class="kpa-app-acc-card__meta">{{ \Illuminate\Support\Str::limit($order->items->pluck('product_name_snapshot')->implode('، ') ?: '—', 48) }}</div>
                        <div class="kpa-app-acc-card__foot">
                            <span>{{ FormatHelper::faMoney($order->total_amount) }}</span>
                            <span class="kpa-app-acc-card__meta">{{ FormatHelper::faDate($order->created_at) }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <div style="padding:12px 18px;">
        {{ $orders->links('vendor.pagination.kpa') }}
    </div>
</div>

</div>
