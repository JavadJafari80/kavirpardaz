@section('title', 'نرخ‌های مالیات' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-catalog-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="kp-page-header">
        <div>
            <h4 class="kp-page-title">نرخ‌های مالیات</h4>
            <p class="kp-page-subtitle">تعریف نرخ‌ها و بازه‌های زمانی کاربردی مالیات بر ارزش افزوده</p>
        </div>
        <button type="button" wire:click="openForm()" class="btn-kp-primary">
            <i class="fas fa-plus"></i>
            <span>نرخ جدید</span>
        </button>
    </div>

    <div class="p-4">
        @if(session()->has('success'))
            <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
        @endif
        @if(session()->has('error'))
            <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
        @endif

        @if($taxRates->isEmpty())
            <div class="empty-state-kp">
                <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m-3-4V7m3 4V4m3 4V4m-3 4V4m3 4V4m3 4V4m-3 4V4m3 4V4m-6 9v-2m3 2v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m3 4v-4m-3-4V7m3 4V4m3 4V4m-3 4V4m3 4V4m3 4V4m3 4V4m3 4V4m-6 9v-2"></path>
                </svg>
                <h3>هیچ نرخ مالیات ثبت نشده است</h3>
                <p>نرخ مالیات پیش‌فرض تعریف کنید.</p>
            </div>
        @else
            <div class="kp-table-wrap">
                <table class="table-kp">
                    <thead>
                    <tr>
                        <th class="kp-col-id">#</th>
                        <th>نام نرخ</th>
                        <th style="width: 120px;">درصد</th>
                        <th style="width: 140px;">از تاریخ</th>
                        <th style="width: 140px;">تا تاریخ</th>
                        <th style="width: 100px;">وضعیت</th>
                        <th class="kp-col-actions">عملیات</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($taxRates as $rate)
                        <tr>
                            <td class="kp-cell-id">{{ $rate->id }}</td>
                            <td class="kp-cell-title">{{ $rate->name }}</td>
                            <td class="kp-cell-num">{{ number_format($rate->rate, 4) }}%</td>
                            <td class="kp-cell-muted">{{ \Morilog\Jalali\Jalalian::fromDateTime($rate->effective_from)->format('Y/m/d') }}</td>
                            <td class="kp-cell-muted">{{ $rate->effective_to ? \Morilog\Jalali\Jalalian::fromDateTime($rate->effective_to)->format('Y/m/d') : 'دائم' }}</td>
                            <td>
                                <span class="badge-kp {{ $rate->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                    {{ $rate->is_active ? 'فعال' : 'غیرفعال' }}
                                </span>
                            </td>
                            <td>
                                <div class="kp-row-actions">
                                    <button type="button" wire:click="openForm({{ $rate->id }})"
                                            class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button type="button" wire:click="toggleTaxRate({{ $rate->id }})"
                                            class="kp-icon-btn kp-icon-btn--toggle" title="{{ $rate->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                        <i class="fas fa-{{ $rate->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                    <button type="button" onclick="return confirm('آیا از حذف این نرخ مالیات مطمئن هستید؟')" wire:click="deleteTaxRate({{ $rate->id }})"
                                            class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if($showForm)
<div class="kp-modal-overlay" wire:click.self="closeForm">
    <div class="kp-modal">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش نرخ مالیات' : 'افزودن نرخ مالیات جدید' }}</h5>
            <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="saveTaxRate" class="space-y-4 p-5">
            <div>
                <label class="form-label">نام نرخ <span class="text-red-500">*</span></label>
                <input type="text" wire:model="name" placeholder="مثال: مالیات ۹٪"
                       class="input-kp @error('name') field-error @enderror">
                @error('name') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">نرخ درصدی <span class="text-red-500">*</span></label>
                <div class="relative">
                    <input type="number" wire:model="rate" min="0" max="100" step="0.0001"
                           class="input-kp pl-10 pr-32 @error('rate') field-error @enderror">
                    <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-kp-text-500 text-xs">%</span>
                </div>
                @error('rate') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">از تاریخ <span class="text-red-500">*</span></label>
                    <input type="date" wire:model="effectiveFrom" class="input-kp @error('effective_from') field-error @enderror">
                    @error('effective_from') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">تا تاریخ</label>
                    <input type="date" wire:model="effectiveTo" class="input-kp">
                </div>
            </div>

            <div class="flex items-end">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900" checked>
                    فعال
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closeForm" class="btn-kp-ghost">انصراف</button>
                <button type="submit" class="btn-kp-primary">ذخیره</button>
            </div>
        </form>
    </div>
</div>
@endif
</div>