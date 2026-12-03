@section('title', 'دسته‌بندی سخت‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.store.partials.page-head', ['title' => 'دسته‌بندی‌ها', 'crumb' => 'دسته‌بندی‌ها'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-microchip"></i> مدیریت سخت‌افزار</div>
                <h4 class="kp-page-title">دسته‌بندی‌ها</h4>
                <p class="kp-page-subtitle">ساختار درختی دسته‌های سخت‌افزار</p>
            </div>
            <button type="button" class="btn-kp-primary" wire:click="openForm()">
                <i class="fas fa-plus"></i> دسته جدید
            </button>
        </div>
        <div class="p-4">
            @include('livewire.admin.store.partials.flash')

            @if (empty($tree))
                <div class="empty-state-kp">
                    <i class="fas fa-sitemap empty-icon"></i>
                    <h3>دسته‌ای ثبت نشده</h3>
                    <p>اولین دسته سخت‌افزار را بسازید.</p>
                </div>
            @else
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th class="kp-col-id">#</th>
                                <th>نام</th>
                                <th>نامک</th>
                                <th style="width:100px;">وضعیت</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $renderRows = function ($nodes, $depth = 0) use (&$renderRows) {
                                    foreach ($nodes as $cat) {
                                        yield ['cat' => $cat, 'depth' => $depth];
                                        if (! empty($cat['children'])) {
                                            yield from $renderRows($cat['children'], $depth + 1);
                                        }
                                    }
                                };
                            @endphp
                            @foreach ($renderRows($tree) as $row)
                                @php $cat = $row['cat']; $depth = $row['depth']; @endphp
                                <tr>
                                    <td class="kp-cell-id">{{ $cat['id'] }}</td>
                                    <td style="font-weight:{{ $depth === 0 ? '700' : '500' }};padding-inline-start:{{ 12 + ($depth * 18) }}px">
                                        @if ($depth > 0)<span class="text-muted">↳</span>@endif
                                        {{ $cat['name'] }}
                                    </td>
                                    <td dir="ltr">{{ $cat['slug'] }}</td>
                                    <td>
                                        <span class="badge-kp {{ ! empty($cat['is_active']) ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                            {{ ! empty($cat['is_active']) ? 'فعال' : 'غیرفعال' }}
                                        </span>
                                    </td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="openForm({{ $cat['id'] }})" title="ویرایش" aria-label="ویرایش">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $cat['id'] }})" wire:confirm="دسته «{{ $cat['name'] }}» حذف شود؟" title="حذف" aria-label="حذف">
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
                    <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش دسته' : 'دسته جدید' }}</h5>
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
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">دسته والد</label>
                            <select class="w-full input-kp select-kp" wire:model="parentId">
                                <option value="">بدون والد</option>
                                @foreach ($flat as $c)
                                    @if ($editingId !== $c->id)
                                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                            @error('parent_id')<div class="text-danger text-xs mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">توضیحات</label>
                            <textarea class="w-full input-kp" wire:model="description" rows="3"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">ترتیب</label>
                            <input class="w-full input-kp" wire:model="sortOrder">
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
