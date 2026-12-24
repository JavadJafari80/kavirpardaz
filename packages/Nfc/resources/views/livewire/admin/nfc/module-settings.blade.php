@section('title', 'تنظیمات ماژول NFC | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.nfc.partials.page-head', ['crumb' => 'تنظیمات ماژول'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden" style="max-width:720px">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-id-card"></i> کارت‌های هوشمند NFC</div>
                <h4 class="kp-page-title">تنظیمات ماژول</h4>
                <p class="kp-page-subtitle">فعال‌سازی، قالب پیش‌فرض، سقف پرداخت و متن رسید</p>
            </div>
        </div>
        <form wire:submit="save" class="p-4">
            @include('livewire.admin.nfc.partials.flash')

            <div class="grid grid-cols-1 gap-3">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-kp-text-600">
                    <input type="checkbox" wire:model="module_enabled" class="rounded border-slate-300"> ماژول فعال باشد
                </label>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">نام شرکت</label>
                    <input class="w-full input-kp" wire:model="company_name">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">قالب پیش‌فرض</label>
                    <select class="w-full input-kp select-kp" wire:model="default_template">
                        @forelse ($templates as $template)
                            <option value="{{ $template->slug }}">{{ $template->name }}</option>
                        @empty
                            <option value="modern-green">سبز مدرن</option>
                        @endforelse
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">رنگ پیش‌فرض</label>
                    <input type="color" class="w-full input-kp" wire:model="default_color">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">حداقل پرداخت (تومان)</label>
                    <input class="w-full input-kp" wire:model="payment_min">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">حداکثر پرداخت (تومان)</label>
                    <input class="w-full input-kp" wire:model="payment_max">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">موبایل مدیر</label>
                    <input class="w-full input-kp" wire:model="admin_mobile" dir="ltr">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">عنوان رسید</label>
                    <input class="w-full input-kp" wire:model="receipt_title">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">متن رسید</label>
                    <textarea class="w-full input-kp" rows="3" wire:model="receipt_footer"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-sm font-medium text-kp-text-600">
                    <input type="checkbox" wire:model="show_contact" class="rounded border-slate-300"> نمایش اطلاعات تماس
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-medium text-kp-text-600">
                    <input type="checkbox" wire:model="stats_enabled" class="rounded border-slate-300"> ثبت آمار
                </label>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn-kp-primary">
                    <i class="fas fa-save"></i> ذخیره تنظیمات
                </button>
            </div>
        </form>
        <div class="p-4 border-t border-slate-100">
            <h5 class="kp-page-title" style="font-size:1rem;">اطلاعات پیش‌فرض NFC</h5>
            <p class="kp-page-subtitle mb-3">
                قالب‌های آماده، تنظیمات اولیه ماژول، کارت پیش‌فرض و منوی ادمین ساخته می‌شوند.
                داده موجود پاک نمی‌شود و اجرای دوباره امن است.
                @if ($hasDefaultData)
                    وضعیت فعلی: قالب‌ها ثبت شده‌اند.
                @else
                    وضعیت فعلی: هنوز اطلاعات پیش‌فرض ساخته نشده است.
                @endif
            </p>
            <button type="button"
                    class="btn-kp-primary"
                    wire:click="seedDefaults"
                    wire:confirm="مایگریشن‌های جدید اجرا می‌شود و اطلاعات پیش‌فرض NFC ساخته می‌شود. داده موجود پاک نمی‌شود. ادامه می‌دهید؟"
                    wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="seedDefaults"><i class="fas fa-seedling"></i> ساخت اطلاعات پیش‌فرض</span>
                <span wire:loading wire:target="seedDefaults"><i class="fas fa-spinner fa-spin"></i> در حال ساخت...</span>
            </button>
        </div>
    </div>
</div>
