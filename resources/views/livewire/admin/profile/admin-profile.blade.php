@section('title', 'پروفایل من' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))
<div class="border border-slate-200 bg-white" style="border-radius: 0.35rem">

    <div class="border-b border-slate-200 px-4 py-4">
        <h4 class="text-base font-semibold text-slate-800">پروفایل من</h4>
        <p class="mb-0 mt-1 text-sm text-slate-500">مدیریت اطلاعات حساب کاربری</p>
    </div>

    @if(session()->has('profile_success'))
        <div class="m-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-700">
            {{ session('profile_success') }}
        </div>
    @endif

    @if(session()->has('password_success'))
        <div class="m-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-700">
            {{ session('password_success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 p-4 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <h5 class="mb-4 text-sm font-semibold text-slate-800">اطلاعات شخصی</h5>
            <form wire:submit.prevent="updateProfile" class="space-y-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">نام و نام خانوادگی</label>
                    <input type="text" wire:model="name"
                           class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 @error('name') border-red-400 @enderror">
                    @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">ایمیل</label>
                    <input type="email" value="{{ $email }}" disabled
                           class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500">
                    <p class="mt-1 text-xs text-slate-400">ایمیل قابل تغییر نیست.</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">تلفن</label>
                    <input type="text" wire:model="phone"
                           class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">جنسیت</label>
                    <select wire:model="gender"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        <option value="">انتخاب کنید</option>
                        <option value="male">مرد</option>
                        <option value="female">زن</option>
                        <option value="other">سایر</option>
                    </select>
                </div>

                <button type="submit" class="btn-admin-primary">
                    ذخیره اطلاعات
                </button>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <h5 class="mb-4 text-sm font-semibold text-slate-800">تغییر رمز عبور</h5>
            <form wire:submit.prevent="updatePassword" class="space-y-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">رمز عبور فعلی</label>
                    <input type="password" wire:model="current_password"
                           class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 @error('current_password') border-red-400 @enderror">
                    @error('current_password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">رمز عبور جدید</label>
                    <input type="password" wire:model="password"
                           class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 @error('password') border-red-400 @enderror">
                    @error('password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">تکرار رمز عبور جدید</label>
                    <input type="password" wire:model="password_confirmation"
                           class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </div>

                <button type="submit" class="btn-admin-warning">
                    تغییر رمز عبور
                </button>
            </form>
        </div>
    </div>
</div>
