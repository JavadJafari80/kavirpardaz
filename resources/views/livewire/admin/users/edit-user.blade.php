@section('title', 'ویرایش کاربر' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))
<div class="border border-slate-200 bg-white" style="border-radius: 0.35rem">

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-4">
        <div>
            <h4 class="text-base font-semibold text-slate-800">ویرایش کاربر</h4>
            <p class="mb-0 mt-1 text-sm text-slate-500">{{ $user->email }}</p>
        </div>
        <a href="{{ route('admin.users.index') }}"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-200">
            <i class="fas fa-arrow-right"></i>
            بازگشت به لیست
        </a>
    </div>

    @if(session()->has('error'))
        <div class="m-4 rounded-lg border border-red-200 bg-red-50 p-3 text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="p-4">
        <form wire:submit.prevent="saveUser" class="mx-auto max-w-2xl space-y-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">نام و نام خانوادگی *</label>
                <input type="text" wire:model="name"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('name') border-red-400 @enderror">
                @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">ایمیل *</label>
                <input type="email" wire:model="email"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('email') border-red-400 @enderror">
                @error('email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">جنسیت</label>
                    <select wire:model="gender"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                        <option value="">انتخاب کنید</option>
                        <option value="male">مرد</option>
                        <option value="female">زن</option>
                        <option value="other">سایر</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">تلفن</label>
                    <input type="text" wire:model="phone"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">آدرس</label>
                <textarea wire:model="address" rows="3"
                          class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100"></textarea>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">تاریخ تولد</label>
                <input type="date" wire:model="birthdate"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">رمز عبور جدید</label>
                <input type="password" wire:model="password" placeholder="در صورت نیاز به تغییر"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('password') border-red-400 @enderror">
                @error('password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">تکرار رمز عبور</label>
                <input type="password" wire:model="password_confirmation"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">نقش کاربر</label>
                <select wire:model="selectedRole"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                    <option value="">بدون نقش</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->role_name }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="w-full btn-admin-primary">
                ذخیره تغییرات
            </button>
        </form>
    </div>
</div>
