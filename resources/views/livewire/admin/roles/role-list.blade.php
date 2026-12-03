@section('title', 'مدیریت نقش‌ها' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))
<div class="border border-slate-200 bg-white" style="border-radius: 0.35rem">

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-4">
        <div>
            <h4 class="text-base font-semibold text-slate-800">مدیریت نقش‌ها</h4>
            <p class="mb-0 mt-1 text-sm text-slate-500">تعریف نقش‌ها و مدیریت سطوح دسترسی</p>
        </div>
        <button type="button" wire:click="openRoleForm(null)"
                class="btn-admin-primary">
            <i class="fas fa-plus"></i>
            <span>افزودن نقش جدید</span>
        </button>
    </div>

    @if(session()->has('message'))
        <div class="m-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-700">
            {{ session('message') }}
        </div>
    @endif

    <div class="p-2">
        <livewire:admin.roles.role-table />
    </div>

    @if($showForm)
            <div class="admin-modal-overlay bg-black/50 p-4" dir="rtl"
                 style="position:fixed;inset:0;z-index:99999;"
                 wire:click.self="closeRoleForm">
                <div class="relative z-[100000] w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
                     wire:click.stop>
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h5 class="text-base font-semibold text-slate-800">
                        {{ $roleId ? 'ویرایش نقش' : 'افزودن نقش جدید' }}
                    </h5>
                    <button type="button" wire:click="closeRoleForm"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form wire:submit.prevent="saveRole" class="space-y-4 p-5">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">نام نقش *</label>
                        <input type="text" wire:model="role_name" placeholder="مثال: مدیر سیستم"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-right outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('role_name') border-red-400 @enderror">
                        @error('role_name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">نوع نقش (شناسه یکتا) *</label>
                        <input type="text" wire:model="role_type" placeholder="مثال: admin"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-right outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('role_type') border-red-400 @enderror">
                        @error('role_type') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-slate-400">فقط حروف انگلیسی، اعداد و خط تیره — مثال: admin, editor, user</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="closeRoleForm" class="btn-admin-secondary">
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
</div>
