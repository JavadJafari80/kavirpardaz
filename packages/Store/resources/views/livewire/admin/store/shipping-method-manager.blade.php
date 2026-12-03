@section('title', 'روش‌های ارسال سخت‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.store.partials.page-head', ['title' => 'روش‌های ارسال', 'crumb' => 'روش‌های ارسال'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-microchip"></i> مدیریت سخت‌افزار</div>
                <h4 class="kp-page-title">روش‌های ارسال</h4>
                <p class="kp-page-subtitle">پست، پیک و تحویل حضوری سخت‌افزار</p>
            </div>
            <button type="button" class="btn-kp-primary" wire:click="openForm()">
                <i class="fas fa-plus"></i> روش جدید
            </button>
        </div>
        <div class="p-4">
            @include('livewire.admin.store.partials.flash')

            @if ($methods->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-truck empty-icon"></i>
                    <h3>روش ارسالی ثبت نشده</h3>
                    <p>حداقل یک روش فعال برای تسویه لازم است.</p>
                </div>
            @else
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th>نام</th>
                                <th>کد</th>
                                <th style="width:100px;">نوع</th>
                                <th style="width:120px;">هزینه پایه</th>
                                <th style="width:90px;">فعال</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($methods as $m)
                                <tr>
                                    <td style="font-weight:600;">{{ $m->name }}</td>
                                    <td dir="ltr">{{ $m->code }}</td>
                                    <td>{{ $m->type }}</td>
                                    <td>{{ number_format((float) $m->base_price) }}</td>
                                    <td>
                                        <span class="badge-kp {{ $m->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                            {{ $m->is_active ? 'بله' : 'خیر' }}
                                        </span>
                                    </td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="openForm({{ $m->id }})" title="ویرایش" aria-label="ویرایش">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $m->id }})" wire:confirm="روش «{{ $m->name }}» حذف شود؟" title="حذف" aria-label="حذف">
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
                    <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش روش ارسال' : 'روش ارسال جدید' }}</h5>
                    <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
                </div>
                <div class="kp-modal-body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">نام</label>
                            <input class="w-full input-kp" wire:model="name">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">کد</label>
                            <input class="w-full input-kp" wire:model="code" dir="ltr">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">نوع</label>
                            <select class="w-full input-kp select-kp" wire:model="type">
                                <option value="courier">پیک</option>
                                <option value="post">پست</option>
                                <option value="pickup">حضوری</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">هزینه پایه</label>
                            <input class="w-full input-kp" wire:model="basePrice">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">هزینه هر کیلو</label>
                            <input class="w-full input-kp" wire:model="pricePerKg">
                        </div>
                        <div class="flex items-end">
                            <label class="inline-flex items-center gap-2 text-sm mb-2"><input type="checkbox" wire:model="isActive"> فعال</label>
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
