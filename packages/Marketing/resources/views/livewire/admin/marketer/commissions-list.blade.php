@section('title', 'پورسانت‌های بازاریابان')

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4">
        <div class="kp-page-header mb-4">
            <h4 class="kp-page-title">پورسانت‌ها</h4>
        </div>
        <div class="flex flex-wrap gap-2 mb-4">
            <input type="search" wire:model.live.debounce.400ms="search" class="border rounded-lg px-3 py-2 text-sm flex-1 min-w-[200px]" placeholder="جستجو…">
            <select wire:model.live="status" class="border rounded-lg px-3 py-2 text-sm">
                <option value="">همه</option>
                <option value="{{ \Packages\Marketing\Models\MarketerCommission::STATUS_CREDITED }}">ثبت‌شده</option>
                <option value="{{ \Packages\Marketing\Models\MarketerCommission::STATUS_REVERSED }}">برگشت‌خورده</option>
            </select>
        </div>
        <livewire:admin.marketer.tables.commissions-table :filters="$filters" :key="'amcom-'.md5($filters['search'].'|'.$filters['status'])" />

        @if ($reverseId)
            <div class="mt-4 p-4 border rounded-xl bg-slate-50">
                <h5 class="font-semibold mb-2">برگشت پورسانت #{{ $reverseId }}</h5>
                <textarea wire:model="reverse_reason" rows="2" class="w-full border rounded-lg p-2 text-sm"></textarea>
                <button type="button" class="btn-kp-primary btn-sm mt-2" wire:click="reverse({{ $reverseId }})">ثبت برگشت</button>
            </div>
        @endif
    </div>
</div>
