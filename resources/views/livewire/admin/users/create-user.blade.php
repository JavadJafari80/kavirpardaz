@section('title', 'ایجاد کاربر' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))
<div class="border border-slate-200 bg-white" style="border-radius: 0.35rem">

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-4">
        <div>
            <h4 class="text-base font-semibold text-slate-800">ایجاد کاربر جدید</h4>
            <p class="mb-0 mt-1 text-sm text-slate-500">ثبت‌نام کاربر جدید در سیستم</p>
        </div>
        <a href="{{ route('admin.users.index') }}"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-200">
            <i class="fas fa-arrow-right"></i>
            بازگشت به لیست
        </a>
    </div>

    @if($showSuccess)
        <div class="m-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-emerald-700">
            کاربر با موفقیت ایجاد شد!
        </div>
    @endif

    @if(session()->has('error'))
        <div class="m-4 rounded-lg border border-red-200 bg-red-50 p-3 text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="p-4">
        <form wire:submit.prevent="saveUser" class="mx-auto max-w-2xl space-y-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">نام و نام خانوادگی *</label>
                <input type="text" wire:model="name" placeholder="مثال: علی محمدی"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('name') border-red-400 @enderror">
                @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">آدرس ایمیل *</label>
                <input type="email" wire:model="email" placeholder="example@gmail.com"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('email') border-red-400 @enderror">
                @error('email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">رمز عبور *</label>
                <input type="password" wire:model="password" placeholder="حداقل ۶ کاراکتر"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('password') border-red-400 @enderror">
                @error('password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">تکرار رمز عبور *</label>
                <input type="password" wire:model="password_confirmation" placeholder="رمز عبور را مجدد وارد کنید"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">نقش کاربر</label>
                <select wire:model="selectedRole"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 @error('selectedRole') border-red-400 @enderror">
                    <option value="">انتخاب نقش</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->role_type ?? $role->name }}</option>
                    @endforeach
                </select>
                @error('selectedRole') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 btn-admin-primary">
                    ایجاد کاربر
                </button>
                <button type="button" wire:click="resetForm" class="btn-admin-secondary">
                    پاک کردن
                </button>
            </div>
        </form>

        <div class="mx-auto mt-6 max-w-2xl rounded-xl border border-sky-200 bg-sky-50 p-4">
            <h3 class="text-sm font-semibold text-sky-800">نکات مهم</h3>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-sky-700">
                <li>رمز عبور باید حداقل ۶ کاراکتر باشد</li>
                <li>ایمیل وارد شده باید یکتا باشد</li>
                <li>پس از ثبت، کاربر می‌تواند وارد سیستم شود</li>
            </ul>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('hide-success', () => {
                setTimeout(() => {
                    Livewire.dispatch('hide-success-message');
                }, 3000);
            });
        });
    </script>
@endpush
