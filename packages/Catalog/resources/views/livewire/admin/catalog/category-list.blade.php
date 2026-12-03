@section('title', 'دسته‌بندی محصولات' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-catalog-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="kp-page-header">
        <div>
            <h4 class="kp-page-title">دسته‌بندی محصولات</h4>
            <p class="kp-page-subtitle">مدیریت ساختار دسته‌بندی، زیردسته و نامک سازگار با سئو</p>
        </div>
        <button type="button" wire:click="openForm()" class="btn-kp-primary">
            <i class="fas fa-plus"></i>
            <span>دسته‌بندی جدید</span>
        </button>
    </div>

    <div class="p-4">
        @if(session()->has('success'))
            <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
        @endif
        @if(session()->has('error'))
            <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
        @endif

        @if(empty($tree))
            <div class="empty-state-kp">
                <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path>
                </svg>
                <h3>هیچ دسته‌بندی ثبت نشده است</h3>
                <p>اولین دسته‌بندی محصولات را ایجاد کنید.</p>
            </div>
        @else
            <div class="kp-table-wrap">
                <table class="table-kp">
                    <thead>
                    <tr>
                        <th class="kp-col-id">#</th>
                        <th>نام دسته‌بندی</th>
                        <th style="width: 170px;">نامک (slug)</th>
                        <th style="width: 150px;">دسته والد</th>
                        <th style="width: 90px;">ترتیب</th>
                        <th style="width: 100px;">وضعیت</th>
                        <th class="kp-col-actions">عملیات</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($tree as $category)
                        @include('livewire.admin.catalog.category-row', ['category' => $category, 'depth' => 0])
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
            <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش دسته‌بندی' : 'افزودن دسته‌بندی جدید' }}</h5>
            <button type="button" wire:click="closeForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="saveCategory" class="space-y-4 p-5">
            <div>
                <label class="form-label">نام دسته‌بندی <span class="text-red-500">*</span></label>
                <input type="text" wire:model="name" placeholder="مثال: نرم‌افزارهای حسابداری Sepidar"
                       class="input-kp @error('name') field-error @enderror">
                @error('name') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">نامک (Slug)</label>
                    <input type="text" wire:model="slug" placeholder="sepidar-software"
                           class="input-kp @error('slug') field-error @enderror">
                    @error('slug') <p class="error-text">{{ $message }}</p> @enderror
                    <p class="form-hint">خالی باقی بمانید تا از نام خودکار تولید شود.</p>
                </div>

                <div>
                    <label class="form-label">دسته والد</label>
                    <select wire:model="parentId" class="input-kp select-kp">
                        <option value="">بدون دسته والد (ریشه)</option>
                        @foreach($categories as $c)
                            <option value="{{ $c['id'] }}">{{ $c['name'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="form-label">توضیحات</label>
                <textarea wire:model="description" rows="3" class="input-kp kp-textarea"></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="form-label">آیکون</label>
                    <input type="text" wire:model="icon" placeholder="fas fa-tag"
                           class="input-kp">
                    <p class="form-hint">کلاس Font Awesome</p>
                </div>
                <div>
                    <label class="form-label">عنوان در مگامنو</label>
                    <input type="text" wire:model="menuTitle" placeholder="خالی = نام دسته"
                           class="input-kp">
                </div>
                <div>
                    <label class="form-label">ترتیب نمایش</label>
                    <input type="number" wire:model="sortOrder" value="0"
                           class="input-kp text-right">
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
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
