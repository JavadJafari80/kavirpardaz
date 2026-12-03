@section('title', 'صدور پیش‌فاکتور تلفنی' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">صدور پیش‌فاکتور تلفنی</h4>
                <p class="kp-page-subtitle">ماشین‌حساب سپیدار، دشت و سپیدار ابری — همان صفحه عمومی داخل پنل</p>
            </div>
            <a href="{{ route('admin.phone-quotes.index') }}" class="btn-kp-ghost">
                <i class="fas fa-list"></i>
                <span>فهرست پیش‌فاکتورها</span>
            </a>
        </div>

        <div class="p-4 md:p-6">
            <div class="flex flex-wrap gap-2 mb-6 border-b border-slate-100 pb-4">
                @foreach ([1 => 'نرم‌افزار', 2 => 'ماشین‌حساب', 3 => 'مشتری', 4 => 'مالی و صدور'] as $n => $label)
                    <button
                        type="button"
                        wire:click="goToStep({{ $n }})"
                        class="px-3 py-2 rounded-xl text-sm font-medium transition {{ $step === $n ? 'btn-kp-primary' : 'btn-kp-ghost' }}"
                    >
                        {{ $n }}. {{ $label }}
                    </button>
                @endforeach
            </div>

            @if ($formError)
                <div class="kp-flash-item error mb-4">{{ $formError }}</div>
            @endif
            @error('customerName') <div class="kp-flash-item error mb-4">{{ $message }}</div> @enderror
            @error('customerPhone') <div class="kp-flash-item error mb-4">{{ $message }}</div> @enderror
            @error('manual_discount_amount') <div class="kp-flash-item error mb-4">{{ $message }}</div> @enderror

            @if ($step === 1)
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($families as $key => $label)
                        <button
                            type="button"
                            wire:click="selectFamily('{{ $key }}')"
                            class="text-right border rounded-2xl p-5 transition {{ $softwareFamily === $key ? 'border-kp-green-900' : 'border-slate-200 hover:border-slate-300 bg-white' }}"
                            style="{{ $softwareFamily === $key ? 'background:#f0f7f4;' : '' }}"
                        >
                            <span class="block text-lg font-bold text-kp-text-900">{{ $label }}</span>
                            <span class="block text-sm text-kp-text-500 mt-1">
                                @if ($key === 'sepidar')
                                    ماشین‌حساب ماژولی سپیدار
                                @elseif ($key === 'dasht')
                                    ماشین‌حساب دشت
                                @else
                                    ماشین‌حساب سپیدار ابری
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
            @endif

            @if ($step === 2)
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-semibold text-kp-text-900">
                            {{ $families[$softwareFamily] ?? $softwareFamily }}
                        </div>
                        <p class="text-xs text-kp-text-500 mt-1">
                            دقیقاً همان ماشین‌حساب صفحه عمومی — انتخاب را کامل کنید سپس ادامه دهید.
                        </p>
                    </div>
                    <button type="button" class="btn-kp-ghost" wire:click="goToStep(1)">
                        <i class="fas fa-exchange-alt"></i>
                        <span>تغییر نرم‌افزار</span>
                    </button>
                </div>

                @if ($selectionReady)
                    <div class="kp-flash-item success mb-4">
                        انتخاب ثبت شد —
                        طرح: <strong>{{ $plan?->name ?? $planSlug }}</strong>
                        · جمع: <strong>{{ number_format((float) ($calculation['total'] ?? 0)) }}</strong>
                    </div>
                @elseif ($softwareFamily === 'cloud')
                    <div class="kp-flash-item info mb-4">
                        برای ادامه، روی «انتخاب برای پیش‌فاکتور» در یکی از طرح‌های آماده یا بسته اختصاصی کلیک کنید.
                    </div>
                @endif

                <div class="phone-quote-calculator border border-slate-200 rounded-2xl p-3 md:p-4 bg-slate-50/40 overflow-x-auto">
                    @if ($softwareFamily === 'sepidar')
                        <livewire:public.module-pricing
                            :ui-mode="'phone_quote'"
                            :key="'pq-module-'.$softwareFamily"
                        />
                    @elseif ($softwareFamily === 'dasht')
                        <livewire:public.dasht-pricing
                            :ui-mode="'phone_quote'"
                            :key="'pq-dasht-'.$softwareFamily"
                        />
                    @elseif ($softwareFamily === 'cloud')
                        <livewire:public.cloud-pricing
                            :ui-mode="'phone_quote'"
                            :key="'pq-cloud-'.$softwareFamily"
                        />
                    @endif
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="btn-kp-primary {{ $selectionReady ? '' : 'opacity-60' }}"
                        wire:click="goToStep(3)"
                        @disabled(! $selectionReady)
                    >
                        <span>ادامه — اطلاعات مشتری</span>
                        <i class="fas fa-arrow-left"></i>
                    </button>
                </div>
            @endif

            @if ($step === 3)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">نام و نام خانوادگی *</label>
                        <input class="input-kp w-full" wire:model="customerName">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">موبایل *</label>
                        <input class="input-kp w-full" dir="ltr" wire:model="customerPhone" placeholder="09xxxxxxxxx">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">نام شرکت</label>
                        <input class="input-kp w-full" wire:model="customerCompany">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">شناسه ملی / کد اقتصادی</label>
                        <input class="input-kp w-full" dir="ltr" wire:model="customerNationalId">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">توضیحات مشتری</label>
                        <textarea class="input-kp w-full" rows="3" wire:model="customerNotes"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-kp-text-500">یادداشت داخلی پشتیبان</label>
                        <textarea class="input-kp w-full" rows="3" wire:model="internalNotes"></textarea>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" class="btn-kp-ghost" wire:click="goToStep(2)">بازگشت به ماشین‌حساب</button>
                    <button type="button" class="btn-kp-primary" wire:click="goToStep(4)">
                        <span>ادامه — بررسی مالی</span>
                        <i class="fas fa-arrow-left"></i>
                    </button>
                </div>
            @endif

            @if ($step === 4)
                <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
                    <div class="lg:col-span-3 space-y-4">
                        <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                            <div class="text-sm text-kp-text-700"><strong>نرم‌افزار:</strong> {{ $families[$softwareFamily] ?? $softwareFamily }}</div>
                            <div class="text-sm text-kp-text-700 mt-1"><strong>طرح:</strong> {{ $plan?->name ?? $planSlug }}</div>
                            @if ($periodMonths)
                                <div class="text-sm text-kp-text-700 mt-1"><strong>دوره:</strong> {{ $periodMonths }} ماه</div>
                            @endif
                            <div class="text-sm text-kp-text-700 mt-1"><strong>مشتری:</strong> {{ $customerName }} — <span dir="ltr">{{ $customerPhone }}</span></div>
                            @if ($customerCompany)
                                <div class="text-sm text-kp-text-700 mt-1"><strong>شرکت:</strong> {{ $customerCompany }}</div>
                            @endif
                        </div>

                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="table-kp">
                                    <thead>
                                    <tr>
                                        <th>قلم</th>
                                        <th style="width:90px;">تعداد</th>
                                        <th style="width:140px;">مبلغ</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach (($calculation['items'] ?? []) as $item)
                                        <tr>
                                            <td class="text-kp-text-700">{{ $item['name'] ?? '-' }}</td>
                                            <td class="text-xs text-kp-text-500">{{ $item['quantity'] ?? 1 }}</td>
                                            <td class="font-medium text-kp-text-900">{{ number_format((float) ($item['line_total'] ?? 0)) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <div class="border border-slate-200 rounded-xl p-4 sticky top-4">
                            <div class="flex justify-between text-sm mb-2">
                                <span class="text-kp-text-500">جمع</span>
                                <strong class="text-kp-text-900">{{ number_format((float) ($calculation['subtotal'] ?? 0)) }}</strong>
                            </div>
                            <div class="flex justify-between text-sm mb-2">
                                <span class="text-kp-text-500">مالیات</span>
                                <strong class="text-kp-text-900">{{ number_format((float) ($calculation['tax_amount'] ?? 0)) }}</strong>
                            </div>

                            @if ($canDiscount)
                                <div class="mt-3">
                                    <label class="mb-1 block text-xs font-medium text-kp-text-500">تخفیف دستی</label>
                                    <input class="input-kp w-full" wire:model.live="manualDiscountAmount" inputmode="decimal">
                                </div>
                            @endif

                            <div class="flex justify-between items-center border-t border-slate-200 mt-3 pt-3">
                                <span class="font-bold text-kp-text-900">مبلغ نهایی</span>
                                <span class="text-xl font-bold text-kp-green-900">{{ number_format((float) $finalPreview) }}</span>
                            </div>

                            <div class="mt-3">
                                <label class="mb-1 block text-xs font-medium text-kp-text-500">اعتبار (روز)</label>
                                <input type="number" min="1" max="60" class="input-kp w-full" wire:model="validDays">
                            </div>

                            <label class="flex items-center gap-2 mt-4 text-sm text-kp-text-700">
                                <input type="checkbox" wire:model="sendSmsAfterIssue">
                                ارسال پیامک لینک پرداخت پس از صدور
                            </label>
                            @if ($sendSmsAfterIssue)
                                <p class="text-xs text-kp-text-500 mt-1">مقصد: <strong dir="ltr">{{ $customerPhone }}</strong></p>
                            @endif

                            <button type="button" class="btn-kp-primary w-100 mt-4" style="width:100%;justify-content:center;" wire:click="issue" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="issue"><i class="fas fa-file-circle-plus"></i> صدور پیش‌فاکتور</span>
                                <span wire:loading wire:target="issue">در حال صدور…</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
