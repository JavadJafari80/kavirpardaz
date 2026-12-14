@php use App\Helpers\FormatHelper; @endphp
<div class="kp-dash">
    @section('title', 'دسته‌بندی آموزش')
    @include('education::admin.partials.page-header', [
        'title' => 'دسته‌بندی آموزش‌ها',
        'subtitle' => 'گروه‌بندی دوره‌های ویدیویی برای فهرست عمومی',
    ])

    @if ($showForm)
    <div class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-sitemap"></i> {{ $editingId ? 'ویرایش دسته‌بندی' : 'دسته‌بندی جدید' }}</div>
            </div>
            <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="cancel">بستن</button>
        </header>
        <form wire:submit="save" class="kp-panel__body">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">نام <span class="text-red-500">*</span></label>
                    <input class="input-kp @error('name') field-error @enderror" wire:model="name">
                    @error('name')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">نامک</label>
                    <input class="input-kp" wire:model="slug" dir="ltr">
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">توضیح</label>
                    <textarea class="input-kp" rows="2" wire:model="description"></textarea>
                </div>
                <div>
                    <label class="form-label">ترتیب نمایش</label>
                    <input class="input-kp text-right" type="number" min="0" wire:model="sort_order">
                </div>
                <div>
                    <label class="form-label">تصویر</label>
                    <input class="input-kp" type="file" wire:model="image" accept="image/*">
                    @error('image')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label class="ios-switch" style="display:flex;align-items:center;gap:8px;">
                        <input type="checkbox" wire:model="is_active"> <span style="font-size:12px;">فعال</span>
                    </label>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
                <button type="button" class="btn-kp-ghost" wire:click="cancel">انصراف</button>
                <button class="btn-kp-primary" type="submit">ذخیره</button>
            </div>
        </form>
    </div>
    @endif

    <div class="kp-panel">
        <header class="kp-panel__head">
            <div class="kp-panel__title"><i class="fas fa-folder-tree"></i> فهرست دسته‌ها <span class="count-pill">{{ FormatHelper::faNum($categories->total()) }}</span></div>
            @unless ($showForm)
                <button type="button" class="btn-kp-primary btn-kp-sm" wire:click="openCreate"><i class="fas fa-plus"></i> دسته‌بندی جدید</button>
            @endunless
        </header>
        @if ($categories->isEmpty())
            <div class="kp-mini-empty"><i class="fas fa-sitemap"></i><span>دسته‌بندی ثبت نشده است.</span></div>
        @else
            <div style="overflow-x:auto;">
                <table class="kp-today-table">
                    <thead><tr><th>ترتیب</th><th>نام</th><th>وضعیت</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr wire:key="category-{{ $category->id }}">
                                <td>{{ FormatHelper::faNum($category->sort_order) }}</td>
                                <td>
                                    <span style="font-weight:600;">{{ $category->name }}</span>
                                    @if ($category->slug)<span class="kp-product-cell-dash" style="display:block;" dir="ltr">{{ $category->slug }}</span>@endif
                                </td>
                                <td><span class="badge-kp {{ $category->is_active ? 'badge-kp-success' : 'badge-kp-neutral' }}">{{ $category->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
                                <td>
                                    <div class="kp-row-actions">
                                        <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="edit({{ $category->id }})" title="ویرایش"><i class="far fa-pen-to-square"></i></button>
                                        <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $category->id }})" wire:confirm="دسته‌بندی «{{ $category->name }}» حذف شود؟ دوره‌های قبلی باقی می‌مانند." title="حذف"><i class="far fa-trash-can"></i></button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="kp-panel__body" style="padding-top:12px;">{{ $categories->links() }}</div>
        @endif
    </div>
</div>
