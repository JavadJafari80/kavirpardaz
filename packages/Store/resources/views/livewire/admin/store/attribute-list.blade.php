@section('title', 'ویژگی‌های سخت‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.store.partials.page-head', ['title' => 'ویژگی‌ها', 'crumb' => 'ویژگی‌ها'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-microchip"></i> مدیریت سخت‌افزار</div>
                <h4 class="kp-page-title">ویژگی‌ها</h4>
                <p class="kp-page-subtitle">ویژگی‌های فیلترپذیر و مقادیر قابل انتخاب محصولات</p>
            </div>
            <button type="button" class="btn-kp-primary" wire:click="openForm()">
                <i class="fas fa-plus"></i> ویژگی جدید
            </button>
        </div>
        <div class="p-4">
            @include('livewire.admin.store.partials.flash')

            @if ($attributes->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-tags empty-icon"></i>
                    <h3>ویژگی ثبت نشده</h3>
                    <p>برای فیلتر سخت‌افزار، ویژگی‌هایی مانند رم و ظرفیت تعریف کنید.</p>
                </div>
            @else
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th>نام</th>
                                <th style="width:120px;">نوع</th>
                                <th style="width:90px;">مقادیر</th>
                                <th style="width:100px;">وضعیت</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attributes as $attr)
                                <tr>
                                    <td style="font-weight:600;">{{ $attr->name }}</td>
                                    <td>{{ $types[$attr->type] ?? $attr->type }}</td>
                                    <td>{{ $attr->values->count() }}</td>
                                    <td>
                                        <span class="badge-kp {{ $attr->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                            {{ $attr->is_active ? 'فعال' : 'غیرفعال' }}
                                        </span>
                                    </td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <button type="button" class="kp-icon-btn kp-icon-btn--view" wire:click="manageValues({{ $attr->id }})" title="مقادیر" aria-label="مقادیر">
                                                <i class="fas fa-list-ul"></i>
                                            </button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="openForm({{ $attr->id }})" title="ویرایش" aria-label="ویرایش">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $attr->id }})" wire:confirm="ویژگی «{{ $attr->name }}» حذف شود؟" title="حذف" aria-label="حذف">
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
                    <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش ویژگی' : 'ویژگی جدید' }}</h5>
                    <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
                </div>
                <div class="kp-modal-body">
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">نام</label>
                            <input class="w-full input-kp" wire:model="name">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">نامک</label>
                            <input class="w-full input-kp" wire:model="slug" dir="ltr">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">نوع</label>
                            <select class="w-full input-kp select-kp" wire:model="type">
                                @foreach ($types as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-kp-text-500">دسته‌های مرتبط</label>
                            <select class="w-full input-kp select-kp" wire:model="categoryIds" multiple size="5">
                                @foreach ($categories as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" wire:model="isFilterable"> قابل فیلتر</label>
                        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" wire:model="showOnProduct"> نمایش در محصول</label>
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

    @if ($managingValuesFor)
        <div class="kp-modal-overlay" wire:click.self="closeValues">
            <div class="kp-modal">
                <div class="kp-modal-header">
                    <h5 class="kp-modal-title">مقادیر ویژگی</h5>
                    <button type="button" wire:click="closeValues" class="kp-modal-close"><i class="fas fa-times"></i></button>
                </div>
                <div class="kp-modal-body">
                    <div class="d-flex gap-2 mb-3 flex-wrap">
                        <input class="input-kp flex-grow-1" style="min-width:140px" wire:model="valueLabel" placeholder="مقدار">
                        <input class="input-kp" style="min-width:120px" wire:model="valueSlug" placeholder="نامک" dir="ltr">
                        <button type="button" class="btn-kp-primary" wire:click="addValue">افزودن</button>
                    </div>
                    <div class="kp-table-wrap">
                        <table class="table-kp">
                            <thead><tr><th>مقدار</th><th class="kp-col-actions">عملیات</th></tr></thead>
                            <tbody>
                                @forelse ($valueRows as $val)
                                    <tr>
                                        <td>{{ $val->value }}</td>
                                        <td>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="deleteValue({{ $val->id }})" title="حذف مقدار" aria-label="حذف">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" class="text-muted text-center py-3">مقداری ثبت نشده.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
