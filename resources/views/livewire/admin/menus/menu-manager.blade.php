@section('title', 'مدیریت منو' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))
<div class="border border-slate-200 bg-white" style="border-radius: 0.35rem">

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-4">
        <div>
            <h4 class="text-base font-semibold text-slate-800">مدیریت منوی پنل</h4>
            <p class="mb-0 mt-1 text-sm text-slate-500">بخش‌ها و زیرمنوهای سایدبار و سطوح دسترسی</p>
        </div>
        <button wire:click="openSectionModal"
                class="btn-admin-primary">
            <i class="fas fa-plus"></i>
            <span>بخش جدید</span>
        </button>
    </div>

    @if(session()->has('success'))
        <div class="m-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 p-4 xl:grid-cols-2">
        @foreach($sections as $section)
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
                    <div class="flex items-center gap-2 font-semibold text-slate-800">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                            <i class="{{ $section->icon }}"></i>
                        </span>
                        <span>{{ $section->name }}</span>
                    </div>
                    <div class="flex gap-2">
                        <button wire:click="openSectionModal({{ $section->id }})"
                                class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700 hover:bg-amber-100">
                            ویرایش
                        </button>
                        <button wire:click="deleteSection({{ $section->id }})"
                                wire:confirm="این بخش و همه زیرمنوهایش حذف شوند؟"
                                class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100">
                            حذف
                        </button>
                    </div>
                </div>

                <div class="p-4">
                    @if($section->subsections->isEmpty())
                        <p class="mb-3 text-sm text-slate-500">زیرمنویی ثبت نشده.</p>
                    @else
                        <div class="space-y-2">
                            @foreach($section->subsections as $sub)
                                <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3 py-3">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 font-medium text-slate-800">
                                            @if($sub->icon)
                                                <i class="{{ $sub->icon }} text-slate-400"></i>
                                            @endif
                                            <span>{{ $sub->name }}</span>
                                        </div>
                                        <div class="mt-1 truncate text-xs text-slate-500">{{ $sub->link }}</div>
                                    </div>
                                    <div class="flex shrink-0 gap-2">
                                        <button wire:click="openSubsectionModal({{ $section->id }}, {{ $sub->id }})"
                                                class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700 hover:bg-slate-100">
                                            ویرایش
                                        </button>
                                        <button wire:click="deleteSubsection({{ $sub->id }})"
                                                wire:confirm="این زیرمنو حذف شود؟"
                                                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs text-red-700 hover:bg-red-100">
                                            حذف
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <button wire:click="openSubsectionModal({{ $section->id }})"
                            class="mt-3 rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm font-medium text-indigo-700 transition hover:bg-indigo-100">
                        افزودن زیرمنو
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    @if($showSectionModal)
        <div class="admin-modal-overlay bg-black/50 p-4">
            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
                <div class="border-b border-slate-200 px-5 py-4">
                    <div class="flex items-center justify-between">
                        <h5 class="text-base font-semibold text-slate-800">{{ $editingSectionId ? 'ویرایش بخش' : 'بخش جدید' }}</h5>
                        <button type="button" wire:click="$set('showSectionModal', false)"
                                class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <form wire:submit.prevent="saveSection" class="p-5">
                    <div class="mb-4">
                        <label class="mb-1 block text-xs font-medium text-slate-500">نام بخش</label>
                        <input type="text" wire:model="sectionName"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('sectionName') border-red-400 @enderror">
                        @error('sectionName') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="mb-1 block text-xs font-medium text-slate-500">آیکون</label>
                        <div class="flex gap-2">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-slate-50">
                                <i class="{{ $sectionIcon ?: 'fas fa-folder' }}"></i>
                            </span>
                            <input type="text" wire:model="sectionIcon" placeholder="fas fa-users"
                                   class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                            <button type="button" wire:click="$dispatch('openIconPicker', { targetInput: 'sectionIcon' })"
                                    class="btn-admin-secondary">
                                انتخاب آیکون
                            </button>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showSectionModal', false)" class="btn-admin-secondary">
                            انصراف
                        </button>
                        <button type="submit" class="btn-admin-primary">
                            ذخیره
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($showSubsectionModal)
        <div class="admin-modal-overlay bg-black/50 p-4">
            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
                <div class="border-b border-slate-200 px-5 py-4">
                    <div class="flex items-center justify-between">
                        <h5 class="text-base font-semibold text-slate-800">{{ $editingSubsectionId ? 'ویرایش زیرمنو' : 'زیرمنوی جدید' }}</h5>
                        <button type="button" wire:click="$set('showSubsectionModal', false)"
                                class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <form wire:submit.prevent="saveSubsection" class="p-5">
                    <div class="mb-4">
                        <label class="mb-1 block text-xs font-medium text-slate-500">نام زیرمنو</label>
                        <input type="text" wire:model="subsectionName"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('subsectionName') border-red-400 @enderror">
                        @error('subsectionName') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="mb-1 block text-xs font-medium text-slate-500">لینک</label>
                        <input type="text" wire:model="subsectionLink" placeholder="admin/users"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('subsectionLink') border-red-400 @enderror">
                        @error('subsectionLink') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="mb-1 block text-xs font-medium text-slate-500">آیکون</label>
                        <div class="flex gap-2">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-slate-50">
                                <i class="{{ $subsectionIcon ?: 'fas fa-link' }}"></i>
                            </span>
                            <input type="text" wire:model="subsectionIcon" placeholder="fas fa-users"
                                   class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                            <button type="button" wire:click="$dispatch('openIconPicker', { targetInput: 'subsectionIcon' })"
                                    class="btn-admin-secondary">
                                انتخاب آیکون
                            </button>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showSubsectionModal', false)" class="btn-admin-secondary">
                            انصراف
                        </button>
                        <button type="submit" class="btn-admin-primary">
                            ذخیره
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @livewire('admin.components.icon-picker')
</div>
