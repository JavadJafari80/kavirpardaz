@section('title', 'ویژگی‌های محصول' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-catalog-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="kp-page-header">
        <div>
            <h4 class="kp-page-title">ویژگی‌های قابل پیکربندی محصول</h4>
            <p class="kp-page-subtitle">تعریف ویژگی‌های قابل پیکربندی برای محصولات</p>
        </div>
        <button type="button" wire:click="openForm()" class="btn-kp-primary">
            <i class="fas fa-plus"></i>
            <span>ویژگی جدید</span>
        </button>
    </div>

    <div class="p-4">
        @if(session()->has('success'))
            <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
        @endif
        @if(session()->has('error'))
            <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
        @endif

        @if($productAttributes->isEmpty())
            <div class="empty-state-kp">
                <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <h3>هیچ ویژگی ثبت نشده است</h3>
                <p>ویژگی‌های قابل پیکربندی برای محصولات تعریف کنید.</p>
            </div>
        @else
            <div class="kp-table-wrap">
                <table class="table-kp">
                    <thead>
                    <tr>
                        <th class="kp-col-id">#</th>
                        <th>نام ویژگی</th>
                        <th style="width: 170px;">نامک</th>
                        <th style="width: 110px;">نوع</th>
                        <th style="width: 220px;">مقادیر</th>
                        <th style="width: 90px;">ترتیب</th>
                        <th style="width: 100px;">وضعیت</th>
                        <th class="kp-col-actions">عملیات</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php
                        $typeLabels = ['text' => 'متن', 'number' => 'عدد', 'select' => 'لیست انتخابی', 'boolean' => 'بله/خیر', 'color' => 'رنگ'];
                    @endphp
                    @foreach($productAttributes as $attribute)
                        <tr>
                            <td class="kp-cell-id">{{ $attribute->id }}</td>
                            <td class="kp-cell-title">{{ $attribute->name }}</td>
                            <td class="kp-cell-muted"><span dir="ltr">{{ $attribute->slug }}</span></td>
                            <td class="kp-cell-muted">{{ $typeLabels[$attribute->type] ?? $attribute->type }}</td>
                            <td class="kp-cell-muted kp-cell-truncate" title="{{ is_array($attribute->options) ? implode('، ', $attribute->options) : '' }}">
                                @if(is_array($attribute->options) && count($attribute->options) > 0)
                                    {{ implode('، ', $attribute->options) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="kp-cell-id">{{ $attribute->sort_order }}</td>
                            <td>
                                <span class="badge-kp {{ $attribute->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                    {{ $attribute->is_active ? 'فعال' : 'غیرفعال' }}
                                </span>
                            </td>
                            <td>
                                <div class="kp-row-actions">
                                    <button type="button" wire:click="openForm({{ $attribute->id }})"
                                            class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button type="button" wire:click="toggleAttribute({{ $attribute->id }})"
                                            class="kp-icon-btn kp-icon-btn--toggle" title="{{ $attribute->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                        <i class="fas fa-{{ $attribute->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                    <button type="button" onclick="return confirm('آیا از حذف این ویژگی مطمئن هستید؟')" wire:click="deleteAttribute({{ $attribute->id }})"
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
            <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش ویژگی' : 'افزودن ویژگی جدید' }}</h5>
            <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="saveAttribute" class="space-y-4 p-5">
            <div>
                <label class="form-label">نام ویژگی <span class="text-red-500">*</span></label>
                <input type="text" wire:model="name" placeholder="مثال: نوع بسته‌بندی"
                       class="input-kp @error('name') field-error @enderror">
                @error('name') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">نامک <span class="text-red-500">*</span></label>
                <input type="text" wire:model="slug" placeholder="packaging_type"
                       class="input-kp @error('slug') field-error @enderror">
                @error('slug') <p class="error-text">{{ $message }}</p> @enderror
                <p class="form-hint">فقط حروف کوچک انگلیسی، عدد، خط تیره و زیرخط.</p>
            </div>

            <div>
                <label class="form-label">نوع مقدار</label>
                <select wire:model="type" class="input-kp select-kp">
                    @foreach(\Packages\Catalog\Http\Livewire\AttributeList::TYPES as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div wire:skip>
                <label class="form-label">مقادیر مجزا (برای نوع «لیست انتخابی»)</label>
                <textarea wire:model="options" rows="4" placeholder="urn: ... " class="input-kp kp-textarea">
هر مقدار در یک خط
                </textarea>
                <p class="form-hint">فقط برای نوع لیست انتخابی لازم است.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="flex items-end">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="is_filterable" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                        قابل فیلتر در فهرست
                    </label>
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="is_required" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                        الزامی برای محصول
                    </label>
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900" checked>
                        فعال
                    </label>
                </div>
                <div>
                    <label class="form-label">ترتیب</label>
                    <input type="number" wire:model="sortOrder" value="0" class="input-kp text-right">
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