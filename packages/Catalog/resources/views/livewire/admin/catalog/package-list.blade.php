@section('title', 'بسته‌ها و پکیج‌های محصول' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-catalog-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="kp-page-header">
        <div>
            <h4 class="kp-page-title">بسته‌ها و پکیج‌ها</h4>
            <p class="kp-page-subtitle">تعریف پکیج‌های محصولی و قیمت‌های اضافه بسته</p>
        </div>
        <button type="button" wire:click="openForm()" class="btn-kp-primary">
            <i class="fas fa-plus"></i>
            <span>بسته جدید</span>
        </button>
    </div>

    <div class="p-4">
        @if(session()->has('success'))
            <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
        @endif
        @if(session()->has('error'))
            <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
        @endif

        @if($packages->isEmpty())
            <div class="empty-state-kp">
                <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6"></path>
                </svg>
                <h3>هیچ بسته ثبت نشده است</h3>
                <p>بسته‌های محصولی تعریف کنید.</p>
            </div>
        @else
            <div class="kp-table-wrap">
                <table class="table-kp">
                    <thead>
                    <tr>
                        <th class="kp-col-id">#</th>
                        <th>نام بسته</th>
                        <th style="width: 180px;">نامک</th>
                        <th style="width: 170px;">قیمت اضافه</th>
                        <th style="width: 90px;">ترتیب</th>
                        <th style="width: 100px;">وضعیت</th>
                        <th class="kp-col-actions">عملیات</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($packages as $package)
                        <tr>
                            <td class="kp-cell-id">{{ $package->id }}</td>
                            <td>
                                <div class="kp-cell-title">{{ $package->name }}</div>
                                @if($package->description)
                                    <span class="kp-cell-sub" dir="rtl">{{ \Illuminate\Support\Str::limit($package->description, 60) }}</span>
                                @endif
                            </td>
                            <td class="kp-cell-muted"><span dir="ltr">{{ $package->slug }}</span></td>
                            <td class="kp-cell-num">{{ number_format($package->price, 2) }} <small>تومان</small></td>
                            <td class="kp-cell-id">{{ $package->sort_order }}</td>
                            <td>
                                <span class="badge-kp {{ $package->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                    {{ $package->is_active ? 'فعال' : 'غیرفعال' }}
                                </span>
                            </td>
                            <td>
                                <div class="kp-row-actions">
                                    <button type="button" wire:click="openForm({{ $package->id }})"
                                            class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button type="button" wire:click="togglePackage({{ $package->id }})"
                                            class="kp-icon-btn kp-icon-btn--toggle" title="{{ $package->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                        <i class="fas fa-{{ $package->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                    <button type="button" onclick="return confirm('آیا از حذف این بسته مطمئن هستید؟')" wire:click="deletePackage({{ $package->id }})"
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
            <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش بسته' : 'افزودن بسته جدید' }}</h5>
            <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="savePackage" class="space-y-4 p-5">
            <div>
                <label class="form-label">نام بسته <span class="text-red-500">*</span></label>
                <input type="text" wire:model="name" placeholder="مثال: پکیج سازمانی کامله"
                       class="input-kp @error('name') field-error @enderror">
                @error('name') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">نامک <span class="text-red-500">*</span></label>
                <input type="text" wire:model="slug" placeholder="enterprise-package"
                       class="input-kp @error('slug') field-error @enderror">
                @error('slug') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">توضیحات</label>
                <textarea wire:model="description" rows="3" class="input-kp kp-textarea"></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="form-label">قیمت اضافه بسته</label>
                    <div class="relative">
                        <input type="number" wire:model="price" min="0" step="0.01"
                               class="input-kp pl-10 pr-32">
                        <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-kp-text-500 text-xs">تومان</span>
                    </div>
                </div>
                <div>
                    <label class="form-label">ترتیب</label>
                    <input type="number" wire:model="sortOrder" value="0" class="input-kp text-right">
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