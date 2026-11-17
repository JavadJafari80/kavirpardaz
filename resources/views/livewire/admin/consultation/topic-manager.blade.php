@php use App\Helpers\FormatHelper; @endphp

<div class="kp-dash">
    @include('livewire.admin.consultation.partials.page-header', [
        'title' => 'موضوعات مشاوره',
        'subtitle' => 'مدیریت موضوعات قابل انتخاب در فرم رزرو — ترتیب، قیمت پایه و وضعیت فعال',
        'actions' => '<button type="button" wire:click="openCreate" class="btn-kp-primary btn-kp-sm"><i class="fas fa-plus"></i> موضوع جدید</button>',
    ])

    <div class="kp-panel">
        @if($showForm)
            <div class="kp-modal-overlay" wire:click.self="$set('showForm', false)" style="position:fixed;">
                <div class="kp-modal" style="max-width:560px;">
                    <div class="kp-modal-header">
                        <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش موضوع' : 'موضوع جدید' }}</h5>
                        <button type="button" wire:click="$set('showForm', false)" class="kp-modal-close"><i class="fas fa-times"></i></button>
                    </div>
                    <form wire:submit.prevent="save" class="p-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div class="md:col-span-2">
                                <label class="form-label">عنوان <span class="text-red-500">*</span></label>
                                <input type="text" wire:model="title" class="input-kp @error('title') field-error @enderror">
                                @error('title') <p class="error-text">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="form-label">توضیحات</label>
                                <textarea wire:model="description" rows="2" class="input-kp"></textarea>
                            </div>
                            <div>
                                <label class="form-label">آیکون (Font Awesome)</label>
                                <input type="text" wire:model="icon" class="input-kp" style="direction:ltr;">
                            </div>
                            <div>
                                <label class="form-label">قیمت پایه (تومان — اختیاری)</label>
                                <input type="number" wire:model="base_price" min="0" class="input-kp text-right">
                                @error('base_price') <p class="error-text">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="form-label">ترتیب نمایش</label>
                                <input type="number" wire:model="sort_order" min="0" class="input-kp text-right">
                            </div>
                            <div class="flex items-center" style="margin-top:22px;">
                                <label class="ios-switch" style="display:flex;align-items:center;gap:8px;">
                                    <input type="checkbox" wire:model="is_active"> <span style="font-size:12px;">فعال</span>
                                </label>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-4 border-t border-slate-100">
                            <button type="button" wire:click="$set('showForm', false)" class="btn-kp-ghost">انصراف</button>
                            <button type="submit" class="btn-kp-primary">ذخیره موضوع</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div style="overflow-x:auto;">
            <table class="kp-today-table">
                <thead>
                <tr><th>ترتیب</th><th>موضوع</th><th>قیمت پایه</th><th>وضعیت</th><th></th></tr>
                </thead>
                <tbody>
                @forelse($topics as $topic)
                    <tr>
                        <td>{{ FormatHelper::faNum($topic->sort_order) }}</td>
                        <td>
                            <div style="display:flex;align-items:center;gap:9px;">
                                <span style="display:grid;place-items:center;width:32px;height:32px;border-radius:8px;background:#E8F1EE;color:#245F4F;font-size:12px;"><i class="{{ $topic->icon }}"></i></span>
                                <span>
                                    <span style="font-weight:600;font-size:12.5px;">{{ $topic->title }}</span>
                                    @if($topic->description)
                                        <span class="kp-product-cell-dash" style="display:block;">{{ \Illuminate\Support\Str::limit($topic->description, 60) }}</span>
                                    @endif
                                </span>
                            </div>
                        </td>
                        <td><span class="kp-cell-num">{{ $topic->base_price !== null ? FormatHelper::faMoney($topic->base_price) : '—' }}</span></td>
                        <td>
                            <button type="button" wire:click="toggleActive({{ $topic->id }})" class="badge-kp {{ $topic->is_active ? 'badge-kp-success' : 'badge-kp-neutral' }}" style="cursor:pointer;">
                                {{ $topic->is_active ? 'فعال' : 'غیرفعال' }}
                            </button>
                        </td>
                        <td>
                            <div class="kp-row-actions">
                                <button type="button" wire:click="moveUp({{ $topic->id }})" class="kp-icon-btn kp-icon-btn--toggle" title="انتقال به بالا"><i class="fas fa-arrow-up"></i></button>
                                <button type="button" wire:click="edit({{ $topic->id }})" class="kp-icon-btn kp-icon-btn--edit" title="ویرایش"><i class="far fa-pen-to-square"></i></button>
                                <button type="button" wire:click="delete({{ $topic->id }})" wire:confirm="آیا از حذف این موضوع مطمئن هستید؟" class="kp-icon-btn kp-icon-btn--delete" title="حذف"><i class="far fa-trash-can"></i></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="kp-mini-empty"><i class="fas fa-list-check"></i><span>موضوعی ثبت نشده است.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
