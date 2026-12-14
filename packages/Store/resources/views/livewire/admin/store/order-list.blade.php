@section('title', 'سفارش‌های سخت‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.store.partials.page-head', ['title' => 'سفارش‌ها', 'crumb' => 'سفارش‌ها'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-microchip"></i> مدیریت سخت‌افزار</div>
                <h4 class="kp-page-title">سفارش‌های سخت‌افزار</h4>
                <p class="kp-page-subtitle">پیگیری پرداخت، ارسال و وضعیت موجودی سفارش‌ها</p>
            </div>
        </div>
        <div class="p-4">
            @include('livewire.admin.store.partials.flash')

            <div class="mb-4" style="max-width:360px">
                <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو</label>
                <input class="w-full input-kp" wire:model.live.debounce.300ms="search" placeholder="شماره سفارش یا موبایل...">
            </div>

            @if ($orders->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-receipt empty-icon"></i>
                    <h3>سفارشی ثبت نشده</h3>
                    <p>سفارش‌های سخت‌افزار اینجا نمایش داده می‌شوند.</p>
                </div>
            @else
                <div class="kp-table-toolbar mb-3"><span class="kp-table-count">{{ $orders->total() }} سفارش</span></div>
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th>شماره</th>
                                <th>خریدار</th>
                                <th style="width:120px;">مبلغ</th>
                                <th style="width:110px;">پرداخت</th>
                                <th style="width:130px;">وضعیت</th>
                                <th style="width:110px;">موجودی</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $o)
                                <tr>
                                    <td>
                                        <div class="kp-cell-title" dir="ltr">{{ $o->order_number }}</div>
                                    </td>
                                    <td>
                                        <div class="kp-cell-title">{{ $o->buyer_name }}</div>
                                        <span class="kp-cell-sub">{{ $o->buyer_mobile }}</span>
                                    </td>
                                    <td class="kp-cell-num">{{ number_format((float) $o->total_amount) }} <small>تومان</small></td>
                                    <td>
                                        <span class="badge-kp {{ $o->payment_status === 'paid' ? 'badge-kp-success' : 'badge-kp-warning' }}">
                                            {{ $o->payment_status === 'paid' ? 'پرداخت‌شده' : $o->payment_status }}
                                        </span>
                                    </td>
                                    <td><span class="badge-kp badge-kp-neutral">{{ $o->status }}</span></td>
                                    <td class="kp-cell-muted">{{ $o->inventory_commit_status ?? '—' }}</td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <button type="button" class="kp-icon-btn kp-icon-btn--view" wire:click="show({{ $o->id }})" title="جزئیات" aria-label="جزئیات">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>

    @if ($detail)
        <div class="kp-modal-overlay" wire:click.self="close">
            <div class="kp-modal" style="max-width:760px">
                <div class="kp-modal-header">
                    <h5 class="kp-modal-title">{{ $detail->order_number }}</h5>
                    <button type="button" wire:click="close" class="kp-modal-close"><i class="fas fa-times"></i></button>
                </div>
                <div class="kp-modal-body">
                    <p class="mb-3">
                        <strong>{{ $detail->buyer_name }}</strong>
                        <span class="text-muted" dir="ltr"> — {{ $detail->buyer_mobile }}</span>
                    </p>

                    <div class="kp-table-wrap mb-3">
                        <table class="table-kp">
                            <thead><tr><th>قلم</th><th>تعداد</th><th>مبلغ</th></tr></thead>
                            <tbody>
                                @foreach ($detail->items as $item)
                                    <tr>
                                        <td>{{ $item->product_name_snapshot }}</td>
                                        <td>{{ $item->quantity }}</td>
                                        <td>{{ number_format((float) $item->line_total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت سفارش</label>
                            <div class="d-flex gap-2">
                                <select class="w-full input-kp select-kp" wire:model="newStatus">
                                    @foreach (\Packages\Store\Models\StoreOrder::STATUSES as $k => $v)
                                        <option value="{{ $k }}">{{ $v }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn-kp-primary" wire:click="updateStatus">ذخیره</button>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">کد رهگیری ارسال</label>
                            <input class="w-full input-kp mb-2" wire:model="trackingCode" dir="ltr">
                            <div class="d-flex gap-2 flex-wrap">
                                <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="ship">ثبت ارسال</button>
                                <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="deliver">تحویل شد</button>
                                @if ($detail->payment_status === 'paid' && $detail->inventory_commit_status !== 'committed')
                                    <button type="button" class="btn-kp-ghost btn-kp-sm" style="color:#9A651D" wire:click="retryInventory">تلاش مجدد موجودی</button>
                                @endif
                            </div>
                            @if ($shipment)
                                <p class="small text-muted mt-2 mb-0">مرسوله: {{ $shipment->status }} — {{ $shipment->tracking_code }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="border border-slate-200 rounded-xl p-3 bg-slate-50 mb-3">
                        <strong>خلاصه فاکتور</strong>
                        <div class="mt-1 text-sm">شماره: {{ $detail->order_number }}</div>
                        <div class="text-sm">حمل: {{ number_format((float) ($detail->shipping_amount ?? 0)) }}</div>
                        <div class="text-sm font-bold">جمع: {{ number_format((float) $detail->total_amount) }} تومان</div>
                    </div>
                    <button type="button" class="btn-kp-ghost btn-kp-sm mb-3" onclick="window.print()">چاپ فاکتور</button>

                    <h6 class="font-bold mb-2">تاریخچه وضعیت</h6>
                    <ul class="small mb-0" style="padding-inline-start:1.1rem">
                        @forelse ($history as $h)
                            <li>{{ $h->from_status ?: '—' }} → {{ $h->to_status }} — {{ fa_datetime($h->created_at) }}</li>
                        @empty
                            <li>بدون تاریخچه</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    @endif
</div>
