<div class="kp-dash">
    @include('livewire.admin.consultation.partials.page-header', [
        'title' => 'انواع برگزاری',
        'subtitle' => 'تنظیمات تلفنی، آنلاین و حضوری — مدت‌های مجاز، تماس، آدرس و لینک جلسه',
        'actions' => '<button type="button" wire:click="openCreate" class="btn-kp-primary btn-kp-sm"><i class="fas fa-plus"></i> نوع جدید</button>',
    ])

    <div class="kp-panel">
        @if($showForm)
            <div class="kp-modal-overlay" wire:click.self="$set('showForm', false)" style="position:fixed;">
                <div class="kp-modal" style="max-width:620px;">
                    <div class="kp-modal-header">
                        <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش نوع برگزاری' : 'نوع برگزاری جدید' }}</h5>
                        <button type="button" wire:click="$set('showForm', false)" class="kp-modal-close"><i class="fas fa-times"></i></button>
                    </div>
                    <form wire:submit.prevent="save" class="p-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="form-label">کلید (phone/online/in_person) <span class="text-red-500">*</span></label>
                                <input type="text" wire:model="key" class="input-kp" style="direction:ltr;">
                                @error('key') <p class="error-text">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="form-label">عنوان <span class="text-red-500">*</span></label>
                                <input type="text" wire:model="title" class="input-kp">
                                @error('title') <p class="error-text">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="form-label">توضیحات</label>
                                <textarea wire:model="description" rows="2" class="input-kp"></textarea>
                            </div>
                            <div>
                                <label class="form-label">جهت تماس تلفنی</label>
                                <select wire:model="call_direction" class="input-kp select-kp">
                                    <option value="consultant">تماس توسط مشاور</option>
                                    <option value="customer">تماس توسط مشتری</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">ترتیب نمایش</label>
                                <input type="number" wire:model="sort_order" min="0" class="input-kp text-right">
                            </div>
                            <div class="md:col-span-2">
                                <label class="form-label">مدت‌های مجاز (خالی = همه مدت‌ها)</label>
                                <div class="flex flex-wrap gap-3">
                                    @foreach($durations as $duration)
                                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;">
                                            <input type="checkbox" wire:model="allowed_duration_ids" value="{{ $duration->id }}">
                                            {{ $duration->title }} دقیقه
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label class="form-label">نشانی محل برگزاری حضوری</label>
                                <input type="text" wire:model="address" class="input-kp">
                            </div>
                            <div class="md:col-span-2">
                                <label class="form-label">لینک پیش‌فرض جلسه آنلاین</label>
                                <input type="url" wire:model="meeting_link" class="input-kp" style="direction:ltr;">
                            </div>
                            <label style="display:flex;align-items:center;gap:8px;font-size:12px;">
                                <input type="checkbox" wire:model="is_active"> فعال
                            </label>
                        </div>
                        <div class="flex justify-end gap-2 pt-4 border-t border-slate-100">
                            <button type="button" wire:click="$set('showForm', false)" class="btn-kp-ghost">انصراف</button>
                            <button type="submit" class="btn-kp-primary">ذخیره</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div style="overflow-x:auto;">
            <table class="kp-today-table">
                <thead>
                <tr><th>نوع</th><th>تنظیمات</th><th>وضعیت</th><th></th></tr>
                </thead>
                <tbody>
                @forelse($types as $type)
                    <tr>
                        <td>
                            <span style="font-weight:700;font-size:12.5px;">{{ $type->title }}</span>
                            <span class="kp-product-cell-dash" style="display:block;direction:ltr;text-align:right;">{{ $type->key }}</span>
                        </td>
                        <td>
                            <div class="kp-cell-badges">
                                @if($type->allowedDurationIds() !== [])
                                    <span class="badge-kp badge-kp-info">مدت‌های محدود</span>
                                @else
                                    <span class="badge-kp badge-kp-neutral">همه مدت‌ها</span>
                                @endif
                                @if($type->setting('call_direction') === 'customer')
                                    <span class="badge-kp badge-kp-info">تماس توسط مشتری</span>
                                @elseif($type->key === 'phone')
                                    <span class="badge-kp badge-kp-info">تماس توسط مشاور</span>
                                @endif
                                @if($type->setting('address'))
                                    <span class="badge-kp badge-kp-gold">آدرس ثبت‌شده</span>
                                @endif
                                @if($type->setting('meeting_link'))
                                    <span class="badge-kp badge-kp-gold">لینک جلسه</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <button type="button" wire:click="toggleActive({{ $type->id }})" class="badge-kp {{ $type->is_active ? 'badge-kp-success' : 'badge-kp-neutral' }}" style="cursor:pointer;">
                                {{ $type->is_active ? 'فعال' : 'غیرفعال' }}
                            </button>
                        </td>
                        <td>
                            <div class="kp-row-actions">
                                <button type="button" wire:click="edit({{ $type->id }})" class="kp-icon-btn kp-icon-btn--edit" title="ویرایش"><i class="far fa-pen-to-square"></i></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="kp-mini-empty"><i class="fas fa-video"></i><span>نوعی ثبت نشده است.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
