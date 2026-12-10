@section('title', 'پیشنهاد قیمت: {{ $quote->quote_number }}' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">پیشنهاد قیمت</h4>
                <p class="kp-page-subtitle">{{ $quote->quote_number }} — snapshotsغيرقابل تحرير</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.crm.quotes') }}" class="btn-kp-ghost">
                    <i class="fas fa-arrow-left mr-1"></i>
                    <span>بازگشت به فهرست</span>
                </a>
            </div>
        </div>

        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                    <div class="text-xs font-medium text-kp-text-500 uppercase mb-1">شماره پیشنهاد</div>
                    <div class="text-xl font-bold text-kp-text-900 font-mono">{{ $quote->quote_number }}</div>
                    <div class="text-xs text-kp-text-500 mt-1">{{ $quote->customer?->full_name ?? $quote->customer_name }}</div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="border border-slate-200 rounded-xl p-3 bg-white">
                        <div class="text-xs font-medium text-kp-text-500">تاريخ صدور</div>
                        <div class="text-sm font-bold text-kp-text-900">{{ $quote->created_at?->format('Y/m/d') }}</div>
                    </div>
                    <div class="border border-slate-200 rounded-xl p-3 bg-white">
                        <div class="text-xs font-medium text-kp-text-500">تاريخ اعتبار</div>
                        <div class="text-sm font-bold text-kp-text-900">{{ $quote->valid_until?->format('Y/m/d') ?? '—' }}</div>
                    </div>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl p-4 mb-6">
                <div class="flex items-center justify-between mb-3">
                    <h5 class="text-sm font-semibold text-kp-text-900">شرایط</h5>
                    <span class="badge-kp text-xs {{ $quote->status === 'accepted' ? 'badge-kp-active' : ($quote->status === 'expired' || $quote->status === 'rejected' ? 'badge-kp-blocked' : 'badge-kp-inactive') }}">
                        {{ $quote->getStatusLabel() }}
                    </span>
                </div>
                <form wire:submit.prevent="updateStatus" class="mt-3">
                    <div class="flex items-center gap-3 md:gap-4">
                        <select wire:model="newStatus" class="input-kp select-kp w-auto max-w-xs">
                            @foreach(\Packages\Sales\Models\Quote::STATUSES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @if($convertible)
                            <button type="submit" class="btn-kp-primary text-sm px-4">تبديل به سفارش</button>
                        @else
                            <button type="submit" class="btn-kp-primary text-sm px-4">تاييد تغيير</button>
                        @endif
                    </div>
                </form>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden mb-6">
                <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                    <h5 class="text-sm font-semibold text-kp-text-900">مربوطات (snapshotsغيرقابل تغيير)</h5>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-kp">
                        <thead>
                        <tr>
                            <th>محصول</th>
                            <th style="width: 110px;">کد کالا</th>
                            <th style="width: 100px;">تعداد</th>
                            <th style="width: 140px;">قیمت واحد</th>
                            <th style="width: 130px;">تخفیف</th>
                            <th style="width: 150px;">مبلغ رديف</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($quote->items as $item)
                            <tr>
                                <td class="text-kp-text-700">{{ $item->product_name_snapshot }}</td>
                                <td class="text-kp-text-500 text-xs">{{ $item->sku_snapshot ?? '—' }}</td>
                                <td class="text-kp-text-500 text-xs">{{ $item->quantity }}</td>
                                <td class="text-kp-text-500 text-xs">{{ number_format($item->unit_price, 2) }} تومان</td>
                                <td class="text-kp-text-500 text-xs">
                                    {{ (int) ($item->discount_percent ?? 0) }}٪
                                    @if((float) ($item->discount_amount ?? 0) > 0)
                                        <span class="block">{{ number_format((float) $item->discount_amount, 0) }} تومان</span>
                                    @endif
                                </td>
                                <td class="font-medium text-kp-text-900">{{ number_format($item->line_total, 2) }} تومان</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50 mb-6">
                <div class="flex justify-between mb-2">
                    <span class="text-kp-text-500 text-sm">مبلغ موقت</span>
                    <span class="text-sm text-kp-text-900">{{ number_format($quote->subtotal, 2) }} تومان</span>
                </div>
                <div class="flex justify-between mb-2">
                    <span class="text-kp-text-500 text-sm">تخفیف</span>
                    <span class="text-sm text-kp-text-900">- {{ number_format($quote->discount_amount, 2) }} تومان</span>
                </div>
                <div class="flex justify-between mb-2">
                    <span class="text-kp-text-500 text-sm">مالیات</span>
                    <span class="text-sm text-kp-text-900">{{ number_format($quote->tax_amount, 2) }} تومان</span>
                </div>
                <div class="border-t border-slate-200 pt-2 mt-2 flex justify-between">
                    <span class="text-sm font-bold text-kp-text-900">مبلغ کل</span>
                    <span class="text-lg font-bold text-kp-green-900">{{ number_format($quote->total_amount, 2) }} تومان</span>
                </div>
            </div>

            @if($quote->terms)
                <div class="border border-slate-200 rounded-xl p-4 mb-6 bg-amber-50">
                    <div class="text-xs font-medium text-amber-700 uppercase mb-2">شرایط و ملاحظات</div>
                    <div class="text-kp-text-700 whitespace-pre-wrap">{{ $quote->terms }}</div>
                </div>
            @endif

            <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                <div>
                    <a href="{{ route('admin.crm.quotes.pdf', $quote) }}"
                       class="btn-kp-primary inline-flex items-center gap-2">
                        <i class="fas fa-file-pdf"></i>
                        <span>دانلود پیش‌فاکتور PDF</span>
                    </a>
                </div>
                <div class="text-xs text-kp-text-500">
                    ایجادکننده: {{ $quote->creator?->name ?? '—' }}
                </div>
            </div>
        </div>
    </div>
</div>
