@section('title', 'درخواست‌های همکاری')

<div class="kp-crm-root space-y-4">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4">
        <div class="kp-page-header mb-4 flex flex-wrap items-center justify-between gap-3">
            <h4 class="kp-page-title">درخواست‌های همکاری در فروش</h4>
            <a href="{{ route('admin.marketer.contract-settings') }}" class="btn-kp-ghost btn-sm">تنظیمات قراردادها</a>
        </div>

        <div class="mb-4">
            <label class="text-sm text-slate-600">فیلتر وضعیت</label>
            <select wire:model.live="status" class="mt-1 border border-slate-200 rounded-lg px-3 py-2 text-sm">
                <option value="">همه وضعیت‌ها</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <livewire:admin.marketer.tables.applications-table :status-filter="$status" :key="'apps-'.$status" />
    </div>
</div>
