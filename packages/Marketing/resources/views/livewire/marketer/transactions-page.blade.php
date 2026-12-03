<div>
    <h1>تاریخچه تراکنش‌ها</h1>
    <p class="kpa-m-lead">گردش کیف پول بازاریاب.</p>

    <div class="kpa-m-card">
        <div class="kpa-m-filters">
            <input type="search" wire:model.live.debounce.400ms="q" placeholder="جستجو در توضیحات…" aria-label="جستجو">
            <input type="text" wire:model.live="type" placeholder="نوع تراکنش (اختیاری)" aria-label="نوع تراکنش">
        </div>
    </div>

    <div class="kpa-m-card kpa-m-card--table">
        <livewire:marketer.tables.transactions-table :filters="$filters" :key="'tx-'.md5($filters['search'].'|'.$filters['type'])" />
    </div>
</div>
