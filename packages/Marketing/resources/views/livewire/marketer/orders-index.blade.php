<div>
    <h1>سفارش‌های من</h1>
    <p class="kpa-m-lead">سفارش‌هایی که برای مشتریان خود ثبت کرده‌اید.</p>

    <div class="kpa-m-card">
        <div class="kpa-m-filters">
            <input type="search" wire:model.live.debounce.400ms="q" placeholder="جستجو شماره یا نام مذاکره…" aria-label="جستجو">
            <select wire:model.live="status" aria-label="وضعیت سفارش">
                <option value="">همه وضعیت‌ها</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="kpa-m-card kpa-m-card--table">
        <livewire:marketer.tables.orders-table :filters="$filters" :key="'ord-'.md5($filters['search'].'|'.$filters['status'])" />
    </div>
</div>
