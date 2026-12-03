@section('title', 'تنظیمات سخت‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.store.partials.page-head', ['title' => 'تنظیمات', 'crumb' => 'تنظیمات'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden" style="max-width:720px">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-microchip"></i> مدیریت سخت‌افزار</div>
                <h4 class="kp-page-title">تنظیمات سخت‌افزار</h4>
                <p class="kp-page-subtitle">عنوان، پشتیبانی و پارامترهای رزرو موجودی</p>
            </div>
        </div>
        <div class="p-4">
            @include('livewire.admin.store.partials.flash')

            <div class="grid grid-cols-1 gap-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">عنوان بخش سخت‌افزار</label>
                    <input class="w-full input-kp" wire:model="shopTitle">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">تلفن پشتیبانی</label>
                    <input class="w-full input-kp" wire:model="supportPhone" dir="ltr">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">حداقل مبلغ ارسال رایگان (تومان)</label>
                    <input class="w-full input-kp" wire:model="freeShippingMin">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">TTL رزرو موجودی (دقیقه)</label>
                    <input class="w-full input-kp" wire:model="reservationTtl">
                </div>
            </div>

            <div class="mt-4">
                <button type="button" class="btn-kp-primary" wire:click="save">
                    <i class="fas fa-save"></i> ذخیره تنظیمات
                </button>
            </div>
        </div>
    </div>
</div>
