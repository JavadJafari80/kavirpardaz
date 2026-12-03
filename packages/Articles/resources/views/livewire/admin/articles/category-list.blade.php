@section('title', 'دسته‌بندی مقالات | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div>
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-folder"></i> مقالات و اخبار</div>
                <h4 class="kp-page-title">دسته‌بندی‌ها</h4>
                <p class="kp-page-subtitle">سازمان‌دهی مقالات در دسته‌های موضوعی</p>
            </div>
            <button type="button" class="btn-kp-primary" wire:click="openForm()">
                <i class="fas fa-plus"></i> دسته جدید
            </button>
        </div>
        <div class="p-4">
            @if (session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            <div class="mb-4" style="max-width:320px">
                <input type="search" class="w-full input-kp" wire:model.live.debounce.300ms="search" placeholder="جستجوی دسته...">
            </div>
            @if ($categories->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-folder-open empty-icon"></i>
                    <h3>دسته‌ای نیست</h3>
                    <p>اولین دسته‌بندی مقالات را بسازید.</p>
                </div>
            @else
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th style="width:64px">تصویر</th>
                                <th>نام</th>
                                <th>نامک</th>
                                <th>مقالات</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $cat)
                                <tr wire:key="acat-{{ $cat->id }}">
                                    <td>
                                        @if ($cat->imageUrl())
                                            <img src="{{ $cat->imageUrl() }}" alt="" class="h-10 w-10 rounded-lg object-cover">
                                        @else
                                            <span class="text-slate-300"><i class="fas fa-image"></i></span>
                                        @endif
                                    </td>
                                    <td class="kp-cell-title">{{ $cat->name }}</td>
                                    <td class="kp-cell-muted" dir="ltr">{{ $cat->slug }}</td>
                                    <td class="kp-cell-num">{{ $cat->articles_count }}</td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="openForm({{ $cat->id }})"><i class="fas fa-pen"></i></button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $cat->id }})" wire:confirm="دسته «{{ $cat->name }}» حذف شود؟"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $categories->links() }}</div>
            @endif
        </div>
    </div>

    @if ($showForm)
        <div class="kp-modal-overlay" wire:click.self="closeForm">
            <div class="kp-modal">
                <h5 class="mb-3 font-semibold">{{ $editingId ? 'ویرایش دسته' : 'دسته جدید' }}</h5>
                <div class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs">نام</label>
                        <input type="text" class="w-full input-kp" wire:model.live.debounce.200ms="name">
                        @error('name') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs">نامک</label>
                        <input type="text" class="w-full input-kp" dir="ltr" wire:model="slug">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs">توضیحات</label>
                        <textarea class="w-full input-kp" rows="3" wire:model="description"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs">ترتیب</label>
                        <input type="number" class="w-full input-kp" wire:model="sortOrder" min="0">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs">تصویر (اختیاری)</label>
                        @if ($currentImage && ! $removeImage)
                            <img src="{{ asset('storage/'.$currentImage) }}" alt="" class="mb-2 h-20 w-20 rounded-lg object-cover">
                        @endif
                        <input type="file" class="w-full text-sm" wire:model="image" accept="image/*">
                        @error('image') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        <button type="button" class="mt-1 text-xs text-red-600" wire:click="clearImage">حذف تصویر</button>
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="btn-kp-secondary" wire:click="closeForm">انصراف</button>
                    <button type="button" class="btn-kp-primary" wire:click="save">ذخیره</button>
                </div>
            </div>
        </div>
    @endif
</div>
