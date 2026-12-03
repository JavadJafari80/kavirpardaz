@section('title', 'برندهای سخت‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.store.partials.page-head', ['title' => 'برندها', 'crumb' => 'برندها'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-microchip"></i> مدیریت سخت‌افزار</div>
                <h4 class="kp-page-title">برندها</h4>
                <p class="kp-page-subtitle">مدیریت برندهای محصولات سخت‌افزار</p>
            </div>
            <button type="button" wire:click="openForm()" class="btn-kp-primary">
                <i class="fas fa-plus"></i> برند جدید
            </button>
        </div>
        <div class="p-4">
            @include('livewire.admin.store.partials.flash')
            <div class="mb-4" style="max-width:320px">
                <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو</label>
                <input type="search" class="w-full input-kp" wire:model.live.debounce.300ms="search" placeholder="نام برند...">
            </div>

            @if ($brands->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-trademark empty-icon"></i>
                    <h3>برندی ثبت نشده</h3>
                    <p>اولین برند سخت‌افزار را ایجاد کنید.</p>
                </div>
            @else
                <div class="kp-table-toolbar mb-3"><span class="kp-table-count">{{ $brands->total() }} برند</span></div>
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th class="kp-col-id">#</th>
                                <th>نام</th>
                                <th>نامک</th>
                                <th style="width:100px;">محصولات</th>
                                <th style="width:100px;">وضعیت</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($brands as $b)
                                <tr wire:key="store-brand-{{ $b->id }}">
                                    <td class="kp-cell-id">{{ $b->id }}</td>
                                    <td>
                                        <div class="kp-cell-title">{{ $b->name }}</div>
                                    </td>
                                    <td class="kp-cell-muted"><span dir="ltr">{{ $b->slug }}</span></td>
                                    <td class="kp-cell-num">{{ $b->products_count }}</td>
                                    <td>
                                        <span class="badge-kp {{ $b->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                            {{ $b->is_active ? 'فعال' : 'غیرفعال' }}
                                        </span>
                                    </td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="openForm({{ $b->id }})" title="ویرایش" aria-label="ویرایش">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $b->id }})" wire:confirm="برند «{{ $b->name }}» حذف شود؟" title="حذف" aria-label="حذف">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $brands->links() }}</div>
            @endif
        </div>
    </div>

    @if ($showForm)
        <div class="kp-modal-overlay" wire:click.self="closeForm">
            <div class="kp-modal">
                <div class="kp-modal-header">
                    <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش برند' : 'برند جدید' }}</h5>
                    <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
                </div>
                <div class="kp-modal-body">
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">نام</label>
                            <input class="w-full input-kp" wire:model="name">
                            @error('name')<div class="text-danger text-xs mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">نامک</label>
                            <input class="w-full input-kp" wire:model="slug" dir="ltr">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">توضیحات</label>
                            <textarea class="w-full input-kp" wire:model="description" rows="3"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">وب‌سایت</label>
                            <input class="w-full input-kp" wire:model="website" dir="ltr">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">لوگو</label>
                            <input class="w-full input-kp" type="file" wire:model="logo" accept="image/*">
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" wire:model="isActive"> فعال</label>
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
