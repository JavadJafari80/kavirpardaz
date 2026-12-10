@section('title', 'پیش‌فاکتور '.$quote->quote_number.' | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">{{ $quote->quote_number }}</h4>
                <p class="kp-page-subtitle">{{ $quote->displayStatus() }} · {{ $quote->softwareFamilyLabel() }}</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('admin.phone-quotes.index') }}" class="btn-kp-ghost">
                    <i class="fas fa-arrow-right"></i>
                    <span>بازگشت</span>
                </a>
                <button type="button" class="btn-kp-ghost" wire:click="downloadPdf">
                    <i class="fas fa-file-pdf"></i>
                    <span>PDF</span>
                </button>
                <button type="button" class="btn-kp-primary" wire:click="sendSms">
                    <i class="fas fa-sms"></i>
                    <span>ارسال پیامک</span>
                </button>
            </div>
        </div>

        <div class="p-6">
            @if (session('success'))
                <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
            @endif

            @if ($publicUrl)
                <div class="border border-sky-200 bg-sky-50 rounded-xl p-4 mb-6">
                    <div class="text-xs font-medium text-sky-700 mb-1">لینک عمومی مشتری</div>
                    <code class="text-sm text-kp-text-900 break-all" dir="ltr">{{ $publicUrl }}</code>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                    <div class="text-xs font-medium text-kp-text-500 mb-2">مشتری</div>
                    <div class="text-base font-bold text-kp-text-900">{{ $quote->customer_name }}</div>
                    <div class="text-sm text-kp-text-500 mt-1" dir="ltr">{{ $quote->customer_phone }}</div>
                    @if ($quote->customer_company)
                        <div class="text-sm text-kp-text-700 mt-1">{{ $quote->customer_company }}</div>
                    @endif
                    @if ($quote->customer_national_id)
                        <div class="text-xs text-kp-text-500 mt-1" dir="ltr">{{ $quote->customer_national_id }}</div>
                    @endif
                    @if ($quote->customer_notes)
                        <div class="mt-3 text-sm text-kp-text-700 border-t border-slate-200 pt-3">{{ $quote->customer_notes }}</div>
                    @endif
                    @if ($quote->internal_notes)
                        <div class="mt-2 text-sm text-amber-700 bg-amber-50 rounded-lg p-2">{{ $quote->internal_notes }}</div>
                    @endif
                </div>

                <div class="border border-slate-200 rounded-xl p-4">
                    <div class="text-xs font-medium text-kp-text-500 mb-3">خلاصه مالی</div>
                    <div class="flex justify-between mb-2 text-sm">
                        <span class="text-kp-text-500">جمع</span>
                        <span class="text-kp-text-900">{{ number_format((float) $quote->subtotal) }}</span>
                    </div>
                    <div class="flex justify-between mb-2 text-sm">
                        <span class="text-kp-text-500">تخفیف</span>
                        <span class="text-kp-text-900">{{ number_format((float) $quote->discount_amount) }}</span>
                    </div>
                    <div class="flex justify-between mb-2 text-sm">
                        <span class="text-kp-text-500">مالیات</span>
                        <span class="text-kp-text-900">{{ number_format((float) $quote->tax_amount) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 mt-2">
                        <span class="font-bold text-kp-text-900">مبلغ نهایی</span>
                        <span class="text-lg font-bold text-kp-green-900">{{ number_format((float) $quote->total_amount) }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 mt-4 text-xs text-kp-text-500">
                        <div>اعتبار تا: <strong class="text-kp-text-900">{{ optional($quote->valid_until)->format('Y/m/d') ?: '—' }}</strong></div>
                        <div>پیامک: <strong class="text-kp-text-900">{{ $quote->sms_status ?? '—' }}</strong> ({{ $quote->sms_attempts }})</div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 mb-6">
                <button type="button" class="btn-kp-ghost" wire:click="rotateLink">
                    <i class="fas fa-link"></i>
                    <span>لینک جدید</span>
                </button>
                <button type="button" class="btn-kp-ghost" style="color:#b91c1c" wire:click="revoke" wire:confirm="ابطال این پیش‌فاکتور؟">
                    <i class="fas fa-ban"></i>
                    <span>ابطال</span>
                </button>
                <div class="flex items-end gap-2 ms-auto">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">تمدید (روز)</label>
                        <input type="number" min="1" max="60" class="input-kp" style="width:100px" wire:model="extendDays">
                    </div>
                    <button type="button" class="btn-kp-primary" wire:click="extend">تمدید اعتبار</button>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden mb-6">
                <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                    <h5 class="text-sm font-semibold text-kp-text-900">اقلام Snapshot</h5>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-kp">
                        <thead>
                        <tr>
                            <th>شرح</th>
                            <th style="width:90px;">تعداد</th>
                            <th style="width:140px;">فی</th>
                            <th style="width:90px;">تخفیف %</th>
                            <th style="width:140px;">مبلغ تخفیف</th>
                            <th style="width:140px;">جمع</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($quote->items as $item)
                            <tr>
                                <td class="text-kp-text-700">{{ $item->product_name_snapshot }}</td>
                                <td class="text-kp-text-500 text-xs">{{ $item->quantity }}</td>
                                <td class="text-kp-text-500 text-xs">{{ number_format((float) $item->unit_price) }}</td>
                                <td class="text-kp-text-500 text-xs">{{ (int) ($item->discount_percent ?? 0) }}٪</td>
                                <td class="text-kp-text-500 text-xs">{{ number_format((float) ($item->discount_amount ?? 0)) }}</td>
                                <td class="font-medium text-kp-text-900">{{ number_format((float) $item->line_total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                    <h5 class="text-sm font-semibold text-kp-text-900">تاریخچه عملیات</h5>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($quote->events as $event)
                        <li class="px-4 py-3 flex justify-between gap-3">
                            <div>
                                <div class="text-sm font-medium text-kp-text-900">{{ $event->event }}</div>
                                <div class="text-xs text-kp-text-500">{{ $event->message }} @if($event->user) · {{ $event->user->name }} @endif</div>
                            </div>
                            <div class="text-xs text-kp-text-500 whitespace-nowrap">{{ $event->created_at?->format('Y/m/d H:i') }}</div>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-kp-text-500">رویدادی ثبت نشده است.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
