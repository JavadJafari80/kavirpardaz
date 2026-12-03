@section('title', 'پیش‌فاکتورهای تلفنی' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">پیش‌فاکتورهای تلفنی</h4>
                <p class="kp-page-subtitle">صدور و پیگیری پیش‌فاکتور سپیدار و دشت برای مشتریان تلفنی</p>
            </div>
            <a href="{{ route('admin.phone-quotes.create') }}" class="btn-kp-primary">
                <i class="fas fa-plus"></i>
                <span>صدور جدید</span>
            </a>
        </div>

        <div class="p-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3 border-b border-slate-100 pb-4 mb-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو</label>
                    <input type="text" wire:model.live.debounce.300ms="search"
                           placeholder="شماره / نام / موبایل / شرکت"
                           class="w-full input-kp">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">نرم‌افزار</label>
                    <select wire:model.live="family" class="w-full input-kp select-kp">
                        <option value="">همه نرم‌افزارها</option>
                        @foreach ($families as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت</label>
                    <select wire:model.live="status" class="w-full input-kp select-kp">
                        <option value="">همه وضعیت‌ها</option>
                        <option value="awaiting_payment">در انتظار پرداخت</option>
                        <option value="paid">پرداخت‌شده</option>
                        <option value="expired">منقضی‌شده</option>
                        <option value="cancelled">باطل‌شده</option>
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="table-kp">
                    <thead>
                    <tr>
                        <th>شماره</th>
                        <th>مشتری</th>
                        <th>موبایل</th>
                        <th>نرم‌افزار</th>
                        <th>مبلغ</th>
                        <th>صدور</th>
                        <th>انقضا</th>
                        <th>صادرکننده</th>
                        <th>وضعیت</th>
                        <th>پیامک</th>
                        <th style="width:70px;"></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($quotes as $quote)
                        @php
                            $status = $quote->displayStatus();
                            $badge = match (true) {
                                str_contains($status, 'پرداخت‌شده') => 'badge-kp-active',
                                str_contains($status, 'باطل') => 'badge-kp-blocked',
                                str_contains($status, 'منقضی') => 'badge-kp-blocked',
                                str_contains($status, 'ناموفق') => 'badge-kp-blocked',
                                default => 'badge-kp-inactive',
                            };
                            $smsBadge = match ($quote->sms_status) {
                                'sent' => 'badge-kp-active',
                                'failed' => 'badge-kp-blocked',
                                'pending' => 'badge-kp-inactive',
                                default => 'badge-kp-neutral',
                            };
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.phone-quotes.show', $quote) }}" class="kp-order-link font-mono">
                                    {{ $quote->quote_number }}
                                </a>
                            </td>
                            <td>
                                <div class="text-sm font-medium text-kp-text-900">{{ $quote->customer_name }}</div>
                                @if ($quote->customer_company)
                                    <div class="text-xs text-kp-text-500">{{ $quote->customer_company }}</div>
                                @endif
                            </td>
                            <td class="text-xs text-kp-text-500" dir="ltr">{{ $quote->customer_phone }}</td>
                            <td class="text-sm text-kp-text-700">{{ $quote->softwareFamilyLabel() }}</td>
                            <td class="font-medium text-kp-text-900 whitespace-nowrap">{{ number_format((float) $quote->total_amount) }}</td>
                            <td class="text-xs text-kp-text-500 whitespace-nowrap">{{ optional($quote->issued_at ?? $quote->created_at)->format('Y/m/d') }}</td>
                            <td class="text-xs text-kp-text-500 whitespace-nowrap">{{ optional($quote->valid_until)->format('Y/m/d') ?: '—' }}</td>
                            <td class="text-sm text-kp-text-700">{{ $quote->creator?->name ?? '—' }}</td>
                            <td><span class="badge-kp text-xs {{ $badge }}">{{ $status }}</span></td>
                            <td><span class="badge-kp text-xs {{ $smsBadge }}">{{ $quote->sms_status ?? '—' }}</span></td>
                            <td>
                                <a href="{{ route('admin.phone-quotes.show', $quote) }}" class="kp-icon-btn kp-icon-btn--toggle" title="جزئیات">
                                    <i class="far fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="kp-mini-empty py-8">
                                    <i class="far fa-file-invoice"></i>
                                    <span>پیش‌فاکتور تلفنی یافت نشد.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $quotes->links('vendor.pagination.kpa') }}
            </div>
        </div>
    </div>
</div>
