@section('title', 'تنظیمات اعلان NFC | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.nfc.partials.page-head', ['crumb' => 'تنظیمات اعلان‌ها'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden" style="max-width:720px">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-id-card"></i> کارت‌های هوشمند NFC</div>
                <h4 class="kp-page-title">تنظیمات اعلان‌ها</h4>
                <p class="kp-page-subtitle">متن پیامک پرداخت و شماره مدیر</p>
            </div>
        </div>
        <form wire:submit="save" class="p-4">
            @include('livewire.admin.nfc.partials.flash')

            <div class="grid grid-cols-1 gap-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">موبایل مدیر</label>
                    <input class="w-full input-kp" wire:model="admin_mobile" dir="ltr">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">متن پیامک پرداخت‌کننده</label>
                    <textarea class="w-full input-kp" rows="4" wire:model="sms_payer_text"></textarea>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">متن پیامک دارنده</label>
                    <textarea class="w-full input-kp" rows="4" wire:model="sms_owner_text"></textarea>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">متن پیامک مدیر</label>
                    <textarea class="w-full input-kp" rows="4" wire:model="sms_admin_text"></textarea>
                </div>
            </div>
            <p class="kp-page-subtitle mt-3">متغیرها: {customer_name} {customer_mobile} {card_name} {card_owner} {amount} {tracking_code} {ref_id} {payment_date} {receipt_url} {company_name}</p>
            <div class="mt-4">
                <button type="submit" class="btn-kp-primary">
                    <i class="fas fa-save"></i> ذخیره تنظیمات
                </button>
            </div>
        </form>
    </div>
</div>
