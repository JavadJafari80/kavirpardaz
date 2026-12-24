@section('title', 'تراکنش‌های NFC | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.nfc.partials.page-head', ['crumb' => 'تراکنش‌ها'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-id-card"></i> کارت‌های هوشمند NFC</div>
                <h4 class="kp-page-title">تراکنش‌ها</h4>
                <p class="kp-page-subtitle">پیگیری پرداخت کارت‌ها، وضعیت درگاه و پیامک</p>
            </div>
            <a class="btn-kp-ghost" href="{{ route('nfc.admin.transactions.export', $filters) }}">
                <i class="fas fa-file-csv"></i> خروجی CSV
            </a>
        </div>
        <div class="p-4">
            @include('livewire.admin.nfc.partials.flash')

            <div class="grid grid-cols-1 gap-3 md:grid-cols-4 border-b border-slate-100 pb-4 mb-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">کارت</label>
                    <select class="w-full input-kp select-kp" wire:model.live="card_id">
                        <option value="">همه کارت‌ها</option>
                        @foreach ($cards as $card)
                            <option value="{{ $card->id }}">{{ $card->admin_title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">دارنده</label>
                    <input class="w-full input-kp" wire:model.live.debounce.300ms="owner">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">پرداخت‌کننده</label>
                    <input class="w-full input-kp" wire:model.live.debounce.300ms="payer">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">موبایل</label>
                    <input class="w-full input-kp" wire:model.live.debounce.300ms="mobile" dir="ltr">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">پیگیری</label>
                    <input class="w-full input-kp" wire:model.live.debounce.300ms="tracking" dir="ltr">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت</label>
                    <select class="w-full input-kp select-kp" wire:model.live="status">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach (\Packages\Nfc\Models\NfcPayment::STATUSES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">از تاریخ</label>
                    <x-jalali-picker class="w-full input-kp" wire:model.live="from" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">تا تاریخ</label>
                    <x-jalali-picker class="w-full input-kp" wire:model.live="to" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">حداقل مبلغ</label>
                    <input class="w-full input-kp" wire:model.live="min_amount">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">حداکثر مبلغ</label>
                    <input class="w-full input-kp" wire:model.live="max_amount">
                </div>
            </div>

            <livewire:admin.nfc.transactions-table :filters="$filters" :key="md5(json_encode($filters))" />
        </div>
    </div>
</div>
