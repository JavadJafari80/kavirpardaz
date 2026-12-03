@section('title','لیست کاربران' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))
<div class="border border-slate-200 bg-white" style="border-radius: 0.35rem">

    @if(session()->has('success'))
        <div class="m-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session()->has('error'))
        <div class="m-4 rounded-lg border border-red-200 bg-red-50 p-3 text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Filters --}}
    <div class="border-b border-slate-200 p-4">

        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">

            {{-- Search --}}
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">
                    جستجو
                </label>

                <input
                        type="text"
                        wire:model.live.debounce.500ms="search"
                        placeholder="نام، ایمیل، تلفن..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm
                           outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                >
            </div>

            {{-- Role --}}
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">
                    نقش
                </label>

                <select
                        wire:model.live="role"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm
                           outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                >
                    <option value="">همه نقش‌ها</option>
                    @foreach($roles as $roleItem)
                        <option value="{{ $roleItem->role_type }}">
                            {{ $roleItem->role_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Gender --}}
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">
                    جنسیت
                </label>

                <select
                        wire:model.live="gender"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm
                           outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                >
                    <option value="">همه</option>
                    <option value="male">مرد</option>
                    <option value="female">زن</option>
                    <option value="other">سایر</option>
                </select>
            </div>

            {{-- Verified --}}
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">
                    وضعیت ایمیل
                </label>

                <select
                        wire:model.live="verified"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm
                           outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                >
                    <option value="">همه</option>
                    <option value="verified">تأیید شده</option>
                    <option value="unverified">تأیید نشده</option>
                </select>
            </div>

            {{-- Reset --}}
            <div class="flex items-end">
                <button
                        wire:click="resetFilters"
                        class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-medium
                           text-slate-700 hover:bg-slate-200 transition"
                >
                    پاک کردن فیلترها
                </button>
            </div>

        </div>
    </div>

    {{-- Table (inside same box) --}}
    <div class="p-2">
        <livewire:admin.users.users-table />

        @include('livewire.admin.users.user-view-modal')
    </div>

</div>