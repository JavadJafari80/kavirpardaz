@section('title', 'سفارش: ' . $order->order_number . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">جزئیات سفارش</h4>
                <p class="kp-page-subtitle">{{ $order->order_number }} — مدیریت وضعیت، پرداخت و اقلام سفارش</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.crm.orders') }}" class="btn-kp-ghost">
                    <i class="fas fa-arrow-left mr-1"></i>
                    <span>بازگشت به فهرست</span>
                </a>
            </div>
        </div>

        <div class="p-6">
            @if(session()->has('success'))
                <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
            @endif
            @if(session()->has('error'))
                <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                    <div class="text-xs font-medium text-kp-text-500 uppercase mb-1">شماره سفارش</div>
                    <div class="text-xl font-bold text-kp-text-900 font-mono">{{ $order->order_number }}</div>
                    <div class="text-xs text-kp-text-500 mt-1">{{ $order->customer?->full_name ?? '—' }}</div>
                </div>
                <div class="border border-slate-200 rounded-xl p-4 bg-white">
                    <div class="text-xs font-medium text-kp-text-500">تاریخ ثبت</div>
                    <div class="text-sm font-bold text-kp-text-900">{{ $order->created_at?->format('Y/m/d H:i') }}</div>
                    <div class="text-xs text-kp-text-500 mt-1">
                        نماینده: {{ $order->assignedUser?->name ?? '—' }}
                    </div>
                </div>
                <div class="border border-slate-200 rounded-xl p-4 bg-white">
                    <div class="text-xs font-medium text-kp-text-500">وضعیت پرداخت</div>
                    <div class="text-sm font-bold text-kp-text-900">{{ $order->getPaymentStatusLabel() }}</div>
                    <div class="text-xs text-kp-text-500 mt-1">
                        پرداخت‌شده: {{ number_format((float) $order->paid_amount, 2) }} تومان
                    </div>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl p-4 mb-6">
                <div class="flex items-center justify-between gap-3 flex-wrap mb-3">
                    <h5 class="text-sm font-semibold text-kp-text-900">اطلاعات خرید و خریدار</h5>
                    @if($order->tracking_code)
                        <a href="{{ route('checkout.receipt', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]) }}"
                           target="_blank" class="btn-kp-outline text-xs px-3 py-1.5">
                            <i class="fas fa-print"></i> {{ ($order->isFullyPaid() ? 'رسید پرداخت' : 'پیش‌فاکتور') }}
                        </a>
                    @endif
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                    <div class="rounded-lg bg-slate-50 p-2">
                        <div class="text-slate-500 mb-1">کد پیگیری سفارش</div>
                        <div class="font-bold text-slate-800" dir="ltr">{{ $order->tracking_code ?? '—' }}</div>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-2">
                        <div class="text-slate-500 mb-1">خریدار</div>
                        <div class="font-bold text-slate-800">{{ $order->getBuyerDisplayName() }}</div>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-2">
                        <div class="text-slate-500 mb-1">موبایل</div>
                        <div class="font-bold text-slate-800" dir="ltr">{{ $order->getBuyerDisplayMobile() }}</div>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-2">
                        <div class="text-slate-500 mb-1">تاریخ پرداخت</div>
                        <div class="font-bold text-slate-800" dir="ltr">{{ $order->paid_at?->format('Y-m-d H:i') ?? '—' }}</div>
                    </div>
                    @if($order->buyer_company)
                        <div class="rounded-lg bg-slate-50 p-2">
                            <div class="text-slate-500 mb-1">کسب‌وکار</div>
                            <div class="font-bold text-slate-800">{{ $order->buyer_company }}</div>
                        </div>
                    @endif
                    @if($order->buyer_national_id)
                        <div class="rounded-lg bg-slate-50 p-2">
                            <div class="text-slate-500 mb-1">شناسه ملی / کد اقتصادی</div>
                            <div class="font-bold text-slate-800" dir="ltr">{{ $order->buyer_national_id }}</div>
                        </div>
                    @endif
                    @if($order->snapshot['period']['name'] ?? null)
                        <div class="rounded-lg bg-slate-50 p-2">
                            <div class="text-slate-500 mb-1">دوره اشتراک</div>
                            <div class="font-bold text-slate-800">{{ $order->snapshot['period']['name'] }} ({{ $order->snapshot['period']['billed_months'] }} ماه پرداختی)</div>
                        </div>
                    @endif
                    @if($order->user_id)
                        <div class="rounded-lg bg-slate-50 p-2">
                            <div class="text-slate-500 mb-1">حساب کاربری</div>
                            <div class="font-bold text-slate-800">#{{ $order->user_id }}</div>
                        </div>
                    @endif
                </div>
                @if($order->snapshot)
                    <details class="mt-3">
                        <summary class="text-xs font-semibold text-kp-text-700 cursor-pointer">جزئیات انتخاب‌های مشتری (Snapshot)</summary>
                        <div class="mt-2 grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach($order->snapshot['modules'] ?? [] as $moduleItem)
                                <div class="flex justify-between text-xs bg-white border border-slate-200 rounded-lg px-3 py-2">
                                    <span>{{ $moduleItem['name'] }} @if(($moduleItem['quantity'] ?? 1) > 1) <span class="text-slate-400">× {{ $moduleItem['quantity'] }}</span>@endif</span>
                                    <span class="font-bold text-slate-700">{{ number_format((float) $moduleItem['line_total'], 0) }}</span>
                                </div>
                            @endforeach
                            @foreach($order->snapshot['options'] ?? [] as $optionItem)
                                <div class="flex justify-between text-xs bg-white border border-slate-200 rounded-lg px-3 py-2">
                                    <span>{{ $optionItem['name'] }} <span class="text-slate-400">× {{ $optionItem['quantity'] }}</span></span>
                                    <span class="font-bold text-slate-700">{{ number_format((float) $optionItem['line_total'], 0) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="border border-slate-200 rounded-xl p-4">
                    <h5 class="text-sm font-semibold text-kp-text-900 mb-3">تغییر وضعیت سفارش</h5>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="badge-kp text-xs {{ $order->status === 'completed' ? 'badge-kp-active' : ($order->status === 'cancelled' || $order->status === 'refunded' ? 'badge-kp-blocked' : 'badge-kp-inactive') }}">
                            {{ $order->getStatusLabel() }}
                        </span>
                    </div>
                    <form wire:submit.prevent="updateStatus" class="flex items-center gap-3">
                        <select wire:model="newStatus" class="input-kp select-kp w-auto max-w-xs">
                            @foreach($orderStatuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-kp-primary text-sm px-4">اعمال</button>
                    </form>
                </div>

                <div class="border border-slate-200 rounded-xl p-4">
                    <h5 class="text-sm font-semibold text-kp-text-900 mb-3">تغییر وضعیت پرداخت</h5>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="badge-kp text-xs {{ $order->payment_status === 'paid' ? 'badge-kp-active' : ($order->payment_status === 'failed' ? 'badge-kp-blocked' : 'badge-kp-inactive') }}">
                            {{ $order->getPaymentStatusLabel() }}
                        </span>
                    </div>
                    <form wire:submit.prevent="updatePaymentStatus" class="flex items-center gap-3">
                        <select wire:model="newPaymentStatus" class="input-kp select-kp w-auto max-w-xs">
                            @foreach($paymentStatuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-kp-primary text-sm px-4">اعمال</button>
                    </form>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden mb-6">
                <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                    <h5 class="text-sm font-semibold text-kp-text-900">اقلام سفارش</h5>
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
                            <th style="width: 150px;">مبلغ ردیف</th>
                        </tr>
                        </thead>
                        <tbody>
                        @if($order->items->isEmpty())
                            <tr>
                                <td colspan="6" class="py-4 text-center text-kp-text-500">قلمی برای این سفارش ثبت نشده است.</td>
                            </tr>
                        @else
                            @foreach($order->items as $item)
                                <tr>
                                    <td class="text-kp-text-700">{{ $item->product_name_snapshot }}</td>
                                    <td class="text-kp-text-500 text-xs">{{ $item->sku_snapshot ?? '—' }}</td>
                                    <td class="text-kp-text-500 text-xs">{{ $item->quantity }}</td>
                                    <td class="text-kp-text-500 text-xs">{{ number_format((float) $item->unit_price, 2) }} تومان</td>
                                    <td class="text-kp-text-500 text-xs">
                                        {{ (int) ($item->discount_percent ?? 0) }}٪
                                        @if((float) ($item->discount_amount ?? 0) > 0)
                                            <span class="block">{{ number_format((float) $item->discount_amount, 0) }} تومان</span>
                                        @endif
                                    </td>
                                    <td class="font-medium text-kp-text-900">{{ number_format((float) $item->line_total, 2) }} تومان</td>
                                </tr>
                            @endforeach
                        @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50 mb-6">
                <div class="flex justify-between mb-2">
                    <span class="text-kp-text-500 text-sm">جمع اقلام</span>
                    <span class="text-sm text-kp-text-900">{{ number_format((float) $order->subtotal, 2) }} تومان</span>
                </div>
                <div class="flex justify-between mb-2">
                    <span class="text-kp-text-500 text-sm">تخفیف</span>
                    <span class="text-sm text-kp-text-900">- {{ number_format((float) $order->discount_amount, 2) }} تومان</span>
                </div>
                <div class="flex justify-between mb-2">
                    <span class="text-kp-text-500 text-sm">مالیات</span>
                    <span class="text-sm text-kp-text-900">{{ number_format((float) $order->tax_amount, 2) }} تومان</span>
                </div>
                <div class="border-t border-slate-200 pt-2 mt-2 flex justify-between">
                    <span class="text-sm font-bold text-kp-text-900">مبلغ کل</span>
                    <span class="text-lg font-bold text-kp-green-900">{{ number_format((float) $order->total_amount, 2) }} تومان</span>
                </div>
                <div class="flex justify-between mt-2">
                    <span class="text-kp-text-500 text-sm">مانده</span>
                    <span class="text-sm font-medium text-rose-600">{{ number_format((float) $order->getOutstandingAmount(), 2) }} تومان</span>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                    <h5 class="text-sm font-semibold text-kp-text-900">تراکنش‌های پرداخت</h5>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-kp">
                        <thead>
                        <tr>
                            <th>شماره پیگیری</th>
                            <th>درگاه</th>
                            <th>مبلغ</th>
                            <th>وضعیت</th>
                            <th>تاریخ پرداخت</th>
                        </tr>
                        </thead>
                        <tbody>
                        @if($order->payments->isEmpty())
                            <tr>
                                <td colspan="5" class="py-4 text-center text-kp-text-500">تراکنشی ثبت نشده است.</td>
                            </tr>
                        @else
                            @foreach($order->payments as $payment)
                                <tr>
                                    <td class="text-kp-text-700 font-mono text-xs">{{ $payment->transaction_reference }}</td>
                                    <td class="text-kp-text-500 text-xs">{{ $payment->gateway }}</td>
                                    <td class="text-kp-text-700 text-xs">{{ number_format((float) $payment->amount, 2) }}</td>
                                    <td>
                                        <span class="badge-kp text-xs {{ $payment->status === 'success' ? 'badge-kp-active' : ($payment->status === 'failed' ? 'badge-kp-blocked' : 'badge-kp-inactive') }}">
                                            {{ $payment->getStatusLabel() }}
                                        </span>
                                    </td>
                                    <td class="text-kp-text-500 text-xs">{{ $payment->paid_at?->format('Y/m/d H:i') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        @endif
                        </tbody>
                    </table>
                </div>
            </div>

            @if($order->internal_notes)
                <div class="border border-slate-200 rounded-xl p-4 mt-6 bg-amber-50">
                    <div class="text-xs font-medium text-amber-700 uppercase mb-2">یادداشت داخلی</div>
                    <div class="text-kp-text-700 whitespace-pre-wrap">{{ $order->internal_notes }}</div>
                </div>
            @endif
        </div>
    </div>
</div>
