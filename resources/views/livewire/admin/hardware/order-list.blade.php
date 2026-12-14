@section('title', 'سفارش‌های سخت‌افزار')
<div class="p-4">
    <div class="kp-page-header"><div><h4 class="kp-page-title">سفارش‌های سخت‌افزار</h4></div></div>
    @if(session('success'))<div class="kp-flash-item success mb-3">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="kp-flash-item error mb-3">{{ session('error') }}</div>@endif
    <input class="form-control mb-3" wire:model.live.debounce.300ms="search" placeholder="جستجو شماره یا موبایل">

    <div class="kp-table-wrap"><table class="table-kp"><thead><tr><th>شماره</th><th>خریدار</th><th>مبلغ</th><th>پرداخت</th><th>وضعیت</th><th>موجودی</th><th></th></tr></thead><tbody>
        @forelse($orders as $o)
            <tr>
                <td dir="ltr">{{ $o->order_number }}</td>
                <td>{{ $o->buyer_name }}<br><small>{{ $o->buyer_mobile }}</small></td>
                <td>{{ number_format((float)$o->total_amount) }}</td>
                <td>{{ $o->payment_status }}</td>
                <td>{{ $o->status }}</td>
                <td>{{ $o->inventory_commit_status ?? '—' }}</td>
                <td><button class="btn-kp-ghost btn-sm" wire:click="show({{ $o->id }})">جزئیات</button></td>
            </tr>
        @empty<tr><td colspan="7">سفارشی نیست.</td></tr>@endforelse
    </tbody></table></div>
    {{ $orders->links() }}
</div>

@if($detail)
<div class="kp-modal-overlay" wire:click.self="close">
    <div class="kp-modal" style="max-width:720px">
        <div class="kp-modal-header"><h5>{{ $detail->order_number }}</h5><button wire:click="close">&times;</button></div>
        <div class="kp-modal-body">
            <p>{{ $detail->buyer_name }} — {{ $detail->buyer_mobile }}</p>
            <ul>
                @foreach($detail->items as $item)
                    <li>{{ $item->product_name_snapshot }} × {{ $item->quantity }} = {{ number_format((float)$item->line_total) }}</li>
                @endforeach
            </ul>
            <div class="mb-2">
                <label class="form-label">وضعیت سفارش</label>
                <div class="d-flex gap-2">
                    <select class="form-control" wire:model="newStatus">
                        @foreach(\Packages\Sales\Models\Order::STATUSES as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    <button class="btn-kp-primary" wire:click="updateStatus">ذخیره</button>
                </div>
            </div>
            <div class="mb-2">
                <label class="form-label">کد رهگیری ارسال</label>
                <input class="form-control mb-2" wire:model="trackingCode">
                <div class="d-flex gap-2 flex-wrap">
                    <button class="btn-kp-ghost" wire:click="ship">ثبت ارسال</button>
                    <button class="btn-kp-ghost" wire:click="deliver">تحویل شد</button>
                    @if($detail->payment_status === 'paid' && $detail->inventory_commit_status !== 'committed')
                        <button class="btn btn-warning" wire:click="retryInventory">تلاش مجدد کسر موجودی</button>
                    @endif
                </div>
                @if($shipment)<p class="small text-muted mt-2">مرسوله: {{ $shipment->status }} — {{ $shipment->tracking_code }}</p>@endif
            </div>
            <div class="border rounded p-2 bg-light" id="hw-invoice">
                <strong>فاکتور</strong>
                <div>شماره: {{ $detail->order_number }}</div>
                <div>جمع: {{ number_format((float)$detail->total_amount) }} تومان</div>
                <div>حمل: {{ number_format((float)($detail->shipping_amount ?? 0)) }}</div>
            </div>
            <button class="btn-kp-ghost mt-2" onclick="window.print()">چاپ فاکتور</button>
            <h6 class="mt-3">تاریخچه وضعیت</h6>
            <ul class="small">
                @forelse($history as $h)
                    <li>{{ $h->from_status }} → {{ $h->to_status }} — {{ fa_datetime($h->created_at) }}</li>
                @empty<li>بدون تاریخچه</li>@endforelse
            </ul>
        </div>
    </div>
</div>
@endif
