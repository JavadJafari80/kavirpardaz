@section('title', 'لاگ فعالیت‌ها' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))
<div class="border border-slate-200 bg-white" style="border-radius: 0.35rem">

    <div class="border-b border-slate-200 px-4 py-4">
        <h4 class="text-base font-semibold text-slate-800">لاگ فعالیت‌ها</h4>
        <p class="mb-0 mt-1 text-sm text-slate-500">ثبت ورود، خروج و تغییرات مهم سیستم</p>
    </div>

    <div class="border-b border-slate-200 p-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">جستجو</label>
                <input type="text" wire:model.live.debounce.400ms="search" placeholder="توضیحات..."
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">عملیات</label>
                <select wire:model.live="action"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                    <option value="">همه</option>
                    @foreach($actions as $item)
                        <option value="{{ $item }}">{{ $item }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">ماژول</label>
                <select wire:model.live="module"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                    <option value="">همه</option>
                    @foreach($modules as $item)
                        @if($item)
                            <option value="{{ $item }}">{{ $item }}</option>
                        @endif
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">کاربر</label>
                <select wire:model.live="userId"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                    <option value="">همه کاربران</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end">
                <button wire:click="resetFilters"
                        class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-200">
                    پاک کردن فیلترها
                </button>
            </div>
        </div>
    </div>

    <div class="p-2">
        <livewire:admin.activity-logs.activity-logs-table />
    </div>
</div>
