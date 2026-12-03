@section('title', 'سفارش‌های بازاریابان')

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4">
        <div class="kp-page-header mb-4">
            <h4 class="kp-page-title">سفارش‌های بازاریابان</h4>
        </div>
        <div class="flex flex-wrap gap-2 mb-4">
            <input type="search" wire:model.live.debounce.400ms="search" class="border rounded-lg px-3 py-2 text-sm flex-1 min-w-[200px]" placeholder="جستجو…">
            <select wire:model.live="status" class="border rounded-lg px-3 py-2 text-sm">
                <option value="">همه</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <livewire:admin.marketer.tables.orders-table :filters="$filters" :key="'amo-'.md5($filters['search'].'|'.$filters['status'])" />
    </div>
</div>
