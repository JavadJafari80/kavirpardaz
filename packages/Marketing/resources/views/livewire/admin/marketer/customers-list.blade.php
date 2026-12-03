@section('title', 'مذاکره‌های بازاریابان')

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4">
        <div class="kp-page-header mb-4">
            <h4 class="kp-page-title">مذاکره‌های دارای بازاریاب</h4>
        </div>
        <input type="search" wire:model.live.debounce.400ms="search" class="border rounded-lg px-3 py-2 text-sm w-full max-w-md mb-4" placeholder="جستجو…">
        <livewire:admin.marketer.tables.customers-table :filters="$filters" :key="'amc-'.md5($filters['search'])" />

        @if ($transferCustomerId)
            <div class="mt-6 p-4 border rounded-xl bg-slate-50">
                <h5 class="font-semibold mb-2">تغییر مالکیت مذاکره #{{ $transferCustomerId }}</h5>
                <select wire:model="to_marketer_user_id" class="border rounded-lg px-3 py-2 text-sm w-full mb-2">
                    <option value="">بدون بازاریاب</option>
                    @foreach ($marketers as $mk)
                        <option value="{{ $mk->id }}">{{ trim($mk->name.' '.($mk->last_name ?? '')) }} — {{ $mk->phone }}</option>
                    @endforeach
                </select>
                <textarea wire:model="transfer_reason" rows="2" class="w-full border rounded-lg p-2 text-sm mb-2" placeholder="دلیل"></textarea>
                <button type="button" class="btn-kp-primary btn-sm" wire:click="transfer">ثبت</button>
            </div>
        @endif
    </div>
</div>
