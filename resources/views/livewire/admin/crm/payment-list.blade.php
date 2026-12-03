@section('title', 'پرداخت‌ها' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">پرداخت‌ها</h4>
                <p class="kp-page-subtitle">پیگیری تراکنش‌های درگاه پرداخت، وضعیت تایید و اتصال به سفارش‌ها</p>
            </div>
        </div>

        <div class="p-4">
            @if(session()->has('success'))
                <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
            @endif
            @if(session()->has('error'))
                <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 gap-3 md:grid-cols-5 border-b border-slate-100 pb-4 mb-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو</label>
                    <input type="text" wire:model.live.debounce.400ms="search"
                           placeholder="شماره رهگیری یا شماره سفارش..."
                           class="w-full input-kp">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت</label>
                    <select wire:model="statusFilter" class="w-full input-kp select-kp">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">درگاه</label>
                    <select wire:model="gatewayFilter" class="w-full input-kp select-kp">
                        <option value="">همه درگاه‌ها</option>
                        <option value="sadad">سداد</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="button" wire:click="loadPayments" class="w-full input-kp btn-kp-ghost">بازخوانی</button>
                </div>
                <div></div>
            </div>

            <div class="overflow-x-auto">
                <livewire:admin.crm.payments-table :filters="$filters" />
            </div>
        </div>
    </div>
</div>
