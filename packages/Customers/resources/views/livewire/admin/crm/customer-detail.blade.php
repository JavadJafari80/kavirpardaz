@section('title', 'پروفایل مشتری: {{ $customer->full_name }}' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">پروفایل مشتری</h4>
                <p class="kp-page-subtitle">{{ $customer->getFullDisplayName() }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.crm.customers') }}" class="btn-kp-ghost">
                    <i class="fas fa-arrow-left mr-1"></i>
                    <span>بازگشت به فهرست</span>
                </a>
            </div>
        </div>

        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4">
                    <div class="text-xs font-medium text-kp-text-500 uppercase">نام کامل</div>
                    <div class="text-lg font-bold text-kp-text-900 mt-1">{{ $customer->full_name }}</div>
                </div>
                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4">
                    <div class="text-xs font-medium text-kp-text-500 uppercase">شرکت</div>
                    <div class="text-lg font-bold text-kp-text-900 mt-1">{{ $customer->company_name ?? '—' }}</div>
                </div>
                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4">
                    <div class="text-xs font-medium text-kp-text-500 uppercase">نوع مشتری</div>
                    <div class="text-lg font-bold text-kp-text-900 mt-1">{{ $customer->getTypeLabel() }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4">
                    <div class="text-xs font-medium text-kp-text-500 uppercase">شماره همراه</div>
                    <div class="text-lg font-bold text-kp-text-900 mt-1">{{ $customer->mobile ?? '—' }}</div>
                </div>
                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4">
                    <div class="text-xs font-medium text-kp-text-500 uppercase">ایمیل</div>
                    <div class="text-lg font-bold text-kp-text-900 mt-1">{{ $customer->email ?? '—' }}</div>
                </div>
                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4">
                    <div class="text-xs font-medium text-kp-text-500 uppercase">کد ملی / شناسه</div>
                    <div class="text-lg font-bold text-kp-text-900 mt-1">{{ $customer->national_id ?? '—' }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4">
                    <div class="text-xs font-medium text-kp-text-500 uppercase">وضعیت</div>
                    <div class="text-lg font-bold mt-1">
                        <span class="badge-kp {{ $customer->status === 'active' ? 'badge-kp-active' : ($customer->status === 'blocked' ? 'badge-kp-blocked' : 'badge-kp-inactive') }}">
                            {{ $customer->getStatusLabel() }}
                        </span>
                    </div>
                </div>
                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4">
                    <div class="text-xs font-medium text-kp-text-500 uppercase">نمايننده فروش</div>
                    <div class="text-lg font-bold text-kp-text-900 mt-1">{{ $customer->assignedUser?->name ?? '—' }}</div>
                </div>
                <div class="border border-slate-200 rounded-xl bg-slate-50 p-4">
                    <div class="text-xs font-medium text-kp-text-500 uppercase">تاریخ ثبت</div>
                    <div class="text-lg font-bold text-kp-text-900 mt-1">{{ $customer->created_at?->format('Y/m/d') }}</div>
                </div>
            </div>

            @if($customer->address)
                <div class="border border-slate-200 rounded-xl bg-white p-4 mb-6">
                    <div class="text-xs font-medium text-kp-text-500 uppercase mb-2">آدرس</div>
                    <div class="text-kp-text-700 whitespace-pre-wrap">{{ $customer->address }}</div>
                </div>
            @endif

            @if($customer->notes)
                <div class="border border-slate-200 rounded-xl bg-amber-50 p-4 mb-6">
                    <div class="text-xs font-medium text-amber-700 uppercase mb-2">یادداشت‌های داخلی</div>
                    <div class="text-kp-text-700 whitespace-pre-wrap">{{ $customer->notes }}</div>
                </div>
            @endif

            <div class="border-t border-slate-100 pt-6">
                <h5 class="text-sm font-semibold text-kp-text-900 mb-4">آمار مشتری</h5>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                    <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                        <div class="text-xs font-medium text-kp-text-500">تعداد سفارش‌ها</div>
                        <div class="text-2xl font-bold text-kp-text-900">{{ $this->orders->count() }}</div>
                    </div>
                    <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                        <div class="text-xs font-medium text-kp-text-500">تعداد پیشنهادها</div>
                        <div class="text-2xl font-bold text-kp-text-900">{{ $this->quotes->count() }}</div>
                    </div>
                    <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                        <div class="text-xs font-medium text-kp-text-500">مبلغ پرداخت شده</div>
                        <div class="text-2xl font-bold text-kp-text-900">{{ number_format($this->payments->where('status', 'success')->sum('amount'), 2) }} تومان</div>
                    </div>
                    <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                        <div class="text-xs font-medium text-kp-text-500">مبلغ کل سفارش‌ها</div>
                        <div class="text-2xl font-bold text-kp-text-900">{{ number_format($this->orders->sum('total_amount'), 2) }} تومان</div>
                    </div>
                </div>
            </div>

            @if($this->quotes->count() > 0)
                <div class="border border-slate-200 rounded-xl overflow-hidden mb-6">
                    <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                        <h5 class="text-sm font-semibold text-kp-text-900">پیشنهادهای قیمت</h5>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-kp">
                            <thead>
                            <tr>
                                <th style="width: 130px;">شماره پیشنهاد</th>
                                <th>تاريخ</th>
                                <th style="width: 130px;">مبلغ</th>
                                <th style="width: 140px;">وضعیت</th>
                                <th style="width: 120px;">عملیات</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($this->quotes as $quote)
                                <tr>
                                    <td class="text-kp-text-500 text-xs">{{ $quote->quote_number }}</td>
                                    <td class="text-kp-text-500 text-xs">{{ $quote->created_at?->format('Y/m/d') }}</td>
                                    <td class="text-kp-text-500 text-xs">{{ number_format($quote->total_amount, 2) }} تومان</td>
                                    <td>
                                        <span class="badge-kp text-xs">{{ $quote->getStatusLabel() }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.crm.quotes.show', $quote) }}"
                                           class="text-kp-green-900 text-xs font-medium hover:underline">مشاهده</a>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if($this->orders->count() > 0)
                <div class="border border-slate-200 rounded-xl overflow-hidden mb-6">
                    <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                        <h5 class="text-sm font-semibold text-kp-text-900">سرفصل سفارش‌ها</h5>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-kp">
                            <thead>
                            <tr>
                                <th style="width: 130px;">شماره سفارش</th>
                                <th>تاريخ</th>
                                <th style="width: 130px;">مبلغ</th>
                                <th style="width: 130px;">وضعیت پرداخت</th>
                                <th style="width: 130px;">وضعیت تکمیل</th>
                                <th style="width: 100px;">عملیات</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($this->orders as $order)
                                <tr>
                                    <td class="text-kp-text-500 text-xs">{{ $order->order_number }}</td>
                                    <td class="text-kp-text-500 text-xs">{{ $order->created_at?->format('Y/m/d') }}</td>
                                    <td class="text-kp-text-500 text-xs">{{ number_format($order->total_amount, 2) }} تومان</td>
                                    <td>
                                        <span class="badge-kp text-xs">{{ $order->getPaymentStatusLabel() }}</span>
                                    </td>
                                    <td>
                                        <span class="badge-kp text-xs">{{ $order->getStatusLabel() }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.crm.orders.show', $order) }}"
                                           class="text-kp-green-900 text-xs font-medium hover:underline">مشاهده</a>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if($this->activities->count() > 0)
                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                        <h5 class="text-sm font-semibold text-kp-text-900">سابقه فعالیت</h5>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($this->activities as $activity)
                            <div class="px-4 py-3 text-sm">
                                <div class="text-kp-text-900 font-medium">{{ $activity->description }}</div>
                                <div class="text-xs text-kp-text-500 mt-1">{{ $activity->created_at?->format('Y/m/d H:i') }} — {{ $activity->user?->name ?? 'ناشناس' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
