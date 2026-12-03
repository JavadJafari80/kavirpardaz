@section('title', 'برچسب‌های مقالات | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div>
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-tags"></i> مقالات و اخبار</div>
                <h4 class="kp-page-title">برچسب‌ها</h4>
                <p class="kp-page-subtitle">برچسب‌گذاری مستقل مقالات برای فیلتر و سئو</p>
            </div>
            <button type="button" class="btn-kp-primary" wire:click="openForm()">
                <i class="fas fa-plus"></i> برچسب جدید
            </button>
        </div>
        <div class="p-4">
            @if (session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            <div class="mb-4" style="max-width:320px">
                <input type="search" class="w-full input-kp" wire:model.live.debounce.300ms="search" placeholder="جستجوی برچسب...">
            </div>
            @if ($tags->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-tags empty-icon"></i>
                    <h3>برچسبی نیست</h3>
                    <p>اولین برچسب را ایجاد کنید.</p>
                </div>
            @else
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th>نام</th>
                                <th>نامک</th>
                                <th>مقالات</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tags as $tag)
                                <tr wire:key="atag-{{ $tag->id }}">
                                    <td class="kp-cell-title">{{ $tag->name }}</td>
                                    <td class="kp-cell-muted" dir="ltr">{{ $tag->slug }}</td>
                                    <td class="kp-cell-num">{{ $tag->articles_count }}</td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="openForm({{ $tag->id }})"><i class="fas fa-pen"></i></button>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $tag->id }})" wire:confirm="برچسب «{{ $tag->name }}» حذف شود؟"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $tags->links() }}</div>
            @endif
        </div>
    </div>

    @if ($showForm)
        <div class="kp-modal-overlay" wire:click.self="closeForm">
            <div class="kp-modal">
                <h5 class="mb-3 font-semibold">{{ $editingId ? 'ویرایش برچسب' : 'برچسب جدید' }}</h5>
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
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="btn-kp-secondary" wire:click="closeForm">انصراف</button>
                    <button type="button" class="btn-kp-primary" wire:click="save">ذخیره</button>
                </div>
            </div>
        </div>
    @endif
</div>
