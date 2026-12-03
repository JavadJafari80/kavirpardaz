@section('title', 'تخفیفات' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-catalog-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="kp-page-header">
        <div>
            <h4 class="kp-page-title">تخفیف‌ها و کوپن‌ها</h4>
            <p class="kp-page-subtitle">مدیریت کدهای تخفیف، تخفیف‌های درصدی و مبلغی و مجوز دستی</p>
        </div>
        <button type="button" wire:click="openForm()" class="btn-kp-primary">
            <i class="fas fa-plus"></i>
            <span>تخفیف جدید</span>
        </button>
    </div>

    <div class="p-4">
        @if(session()->has('success'))
            <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
        @endif
        @if(session()->has('error'))
            <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
        @endif

        @if($discounts->isEmpty())
            <div class="empty-state-kp">
                <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-9z"></path>
                </svg>
                <h3>هیچ تخفیفی ثبت نشده است</h3>
                <p>کد تخفیف جدید تعریف کنید.</p>
            </div>
        @else
            <div class="kp-table-wrap">
                <table class="table-kp">
                    <thead>
                    <tr>
                        <th class="kp-col-id">#</th>
                        <th style="width: 160px;">کد تخفیف</th>
                        <th style="width: 170px;">نوع و مقدار</th>
                        <th>شرایط</th>
                        <th style="width: 190px;">بازه زمانی</th>
                        <th style="width: 100px;">استفاده</th>
                        <th style="width: 150px;">وضعیت</th>
                        <th class="kp-col-actions">عملیات</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($discounts as $discount)
                        <tr>
                            <td class="kp-cell-id">{{ $discount->id }}</td>
                            <td>
                                @if($discount->code)
                                    <span class="kp-cell-title" dir="ltr">{{ $discount->code }}</span>
                                @else
                                    <span class="kp-cell-muted">بدون کد (عمومی)</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge-kp badge-kp-gold">{{ $discount->type === 'percentage' ? 'درصدی' : 'مبلغی' }}</span>
                                <span class="kp-cell-num ms-1">{{ number_format($discount->value, 2) }}{{ $discount->type === 'percentage' ? '%' : '' }}</span>
                                @if($discount->type !== 'percentage')
                                    <small class="kp-cell-muted">تومان</small>
                                @endif
                            </td>
                            <td class="kp-cell-muted">
                                <div>حداقل سفارش: {{ number_format($discount->min_order_amount, 2) }} تومان</div>
                                <div>حداکثر تخفیف: {{ $discount->max_discount_amount ? number_format($discount->max_discount_amount, 2).' تومان' : '—' }}</div>
                            </td>
                            <td class="kp-cell-muted">
                                {{ \Morilog\Jalali\Jalalian::fromDateTime($discount->effective_from)->format('Y/m/d') }}
                                @if($discount->effective_to)
                                    <span dir="ltr">→</span> {{ \Morilog\Jalali\Jalalian::fromDateTime($discount->effective_to)->format('Y/m/d') }}
                                @else
                                    <span class="kp-cell-sub" dir="rtl">بدون تاریخ پایان</span>
                                @endif
                            </td>
                            <td class="kp-cell-num">{{ $discount->used_count }}{{ $discount->usage_limit ? ' / '.$discount->usage_limit : '' }}</td>
                            <td>
                                <div class="kp-cell-badges">
                                    <span class="badge-kp {{ $discount->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                        {{ $discount->is_active ? 'فعال' : 'غیرفعال' }}
                                    </span>
                                    <span class="badge-kp {{ $discount->requires_authorization ? 'badge-kp-gold' : 'badge-kp-inactive' }}">
                                        {{ $discount->requires_authorization ? 'نیاز به تایید' : 'خودکار' }}
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="kp-row-actions">
                                    <button type="button" wire:click="openForm({{ $discount->id }})"
                                            class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button type="button" wire:click="toggleDiscount({{ $discount->id }})"
                                            class="kp-icon-btn kp-icon-btn--toggle" title="{{ $discount->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                        <i class="fas fa-{{ $discount->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                    <button type="button" onclick="return confirm('آیا از حذف این تخفیف مطمئن هستید؟')" wire:click="deleteDiscount({{ $discount->id }})"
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
            <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش تخفیف' : 'افزودن تخفیف جدید' }}</h5>
            <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="saveDiscount" class="space-y-4 p-5">
            <div>
                <label class="form-label">کد تخفیف</label>
                <input type="text" wire:model="code" placeholder="SPRING25"
                       class="input-kp">
                <p class="form-hint">اگر خالی بماند، تخفیف به‌صورت عمومی و بدون کد اعمال می‌شود.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">نوع تخفیف</label>
                    <select wire:model="type" class="input-kp select-kp">
                        <option value="percentage">درصدی</option>
                        <option value="fixed">مبلغی</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">مقدار <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input type="number" wire:model="value" min="0" step="0.01"
                               class="input-kp pl-10 pr-32 @error('value') field-error @enderror">
                        <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-kp-text-500 text-xs">{{ $this->type === 'percentage' ? '%' : 'تومان' }}</span>
                    </div>
                    @error('value') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">حداقل مبلغ سفارش</label>
                    <input type="number" wire:model="minOrderAmount" min="0" step="0.01"
                           class="input-kp text-right">
                </div>
                <div>
                    <label class="form-label">حداکثر مبلغ تخفیف</label>
                    <input type="number" wire:model="maxDiscountAmount" min="0" step="0.01"
                           class="input-kp text-right">
                </div>
                <div>
                    <label class="form-label">محدودیت استفاده (تعداد)</label>
                    <input type="number" wire:model="usageLimit" min="1"
                           class="input-kp text-right">
                    <p class="form-hint">خالی = بدون محدودیت</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">از تاریخ</label>
                    <input type="date" wire:model="effectiveFrom" class="input-kp @error('effective_from') field-error @enderror">
                    @error('effective_from') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">تا تاریخ</label>
                    <input type="date" wire:model="effectiveTo" class="input-kp">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="flex items-end">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="requiresAuthorization" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                        نیازمند تایید دستی مدیر
                    </label>
                    <p class="form-hint">وقتی فعال باشد، تایید مدیر برای اعمال در فاکتور لازم است.</p>
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900" checked>
                        فعال
                    </label>
                </div>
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