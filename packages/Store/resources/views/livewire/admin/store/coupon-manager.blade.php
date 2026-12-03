@section('title', 'کوپن‌های سخت‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.store.partials.page-head', ['title' => 'کوپن‌ها', 'crumb' => 'کوپن‌ها'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-microchip"></i> مدیریت سخت‌افزار</div>
                <h4 class="kp-page-title">کوپن‌ها</h4>
                <p class="kp-page-subtitle">کدهای تخفیف سخت‌افزار</p>
            </div>
            <button type="button" class="btn-kp-primary" wire:click="openForm()">
                <i class="fas fa-plus"></i> کوپن جدید
            </button>
        </div>
        <div class="p-4">
            @include('livewire.admin.store.partials.flash')

            @if ($coupons->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-ticket empty-icon"></i>
                    <h3>کوپنی ثبت نشده</h3>
                    <p>کد تخفیف درصدی یا مبلغی بسازید.</p>
                </div>
            @else
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th>کد</th>
                                <th style="width:100px;">نوع</th>
                                <th style="width:100px;">مقدار</th>
                                <th style="width:120px;">مصرف</th>
                                <th style="width:90px;">فعال</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($coupons as $c)
                                <tr>
                                    <td dir="ltr" style="font-weight:700;">{{ $c->code }}</td>
                                    <td>{{ $c->type === 'percent' ? 'درصدی' : 'مبلغی' }}</td>
                                    <td>{{ $c->value }}</td>
                                    <td>{{ $c->used_count }} / {{ $c->usage_limit ?? '∞' }}</td>
                                    <td>
                                        <span class="badge-kp {{ $c->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                            {{ $c->is_active ? 'بله' : 'خیر' }}
                                        </span>
                                    </td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="openForm({{ $c->id }})" title="ویرایش" aria-label="ویرایش">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $c->id }})" wire:confirm="کوپن «{{ $c->code }}» حذف شود؟" title="حذف" aria-label="حذف">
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

    @if ($showForm)
        <div class="kp-modal-overlay" wire:click.self="closeForm">
            <div class="kp-modal">
                <div class="kp-modal-header">
                    <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش کوپن' : 'کوپن جدید' }}</h5>
                    <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
                </div>
                <div class="kp-modal-body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">کد</label>
                            <input class="w-full input-kp" wire:model="code" dir="ltr">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">نوع</label>
                            <select class="w-full input-kp select-kp" wire:model="type">
                                <option value="percent">درصدی</option>
                                <option value="fixed">مبلغی</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">مقدار</label>
                            <input class="w-full input-kp" wire:model="value">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">حداقل سفارش</label>
                            <input class="w-full input-kp" wire:model="minOrderAmount">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">سقف تخفیف</label>
                            <input class="w-full input-kp" wire:model="maxDiscountAmount">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">سقف مصرف</label>
                            <input class="w-full input-kp" wire:model="usageLimit">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">شروع</label>
                            <input type="datetime-local" class="w-full input-kp" wire:model="startsAt">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">پایان</label>
                            <input type="datetime-local" class="w-full input-kp" wire:model="endsAt">
                        </div>
                        <div class="md:col-span-2">
                            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" wire:model="isActive"> فعال</label>
                        </div>
                    </div>
                </div>
                <div class="kp-modal-footer">
                    <button type="button" class="btn-kp-ghost" wire:click="closeForm">انصراف</button>
                    <button type="button" class="btn-kp-primary" wire:click="save">ذخیره</button>
                </div>
            </div>
        </div>
    @endif
</div>
