@section('title', 'نرخ اختصاصی پورسانت')

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4">
        <div class="kp-page-header mb-4">
            <h4 class="kp-page-title">نرخ اختصاصی بازاریاب × محصول</h4>
        </div>

        <form wire:submit="save" class="grid md:grid-cols-2 gap-3 mb-6 p-4 border rounded-xl bg-slate-50/50">
            <select wire:model="marketer_user_id" class="border rounded-lg px-3 py-2 text-sm">
                <option value="">بازاریاب</option>
                @foreach ($marketers as $m)
                    <option value="{{ $m->id }}">{{ trim($m->name.' '.($m->last_name ?? '')) }}</option>
                @endforeach
            </select>
            <select wire:model="product_id" class="border rounded-lg px-3 py-2 text-sm">
                <option value="">محصول</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                @endforeach
            </select>
            <input type="number" step="0.01" wire:model="rate_percent" class="border rounded-lg px-3 py-2 text-sm" placeholder="درصد" min="0" max="100">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="is_active"> فعال
            </label>
            <button type="submit" class="btn-kp-primary btn-sm md:col-span-2">ذخیره نرخ</button>
        </form>

        <input type="search" wire:model.live.debounce.400ms="marketerSearch" class="border rounded-lg px-3 py-2 text-sm mb-4 w-full max-w-md" placeholder="جستجوی بازاریاب…">

        <table class="w-full text-sm text-right">
            <thead class="border-b text-kp-text-500">
                <tr>
                    <th class="py-2">بازاریاب</th>
                    <th>محصول</th>
                    <th>نرخ</th>
                    <th>فعال</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rates as $row)
                    <tr class="border-b border-slate-50">
                        <td class="py-2">{{ $row->marketer?->phone }}</td>
                        <td>{{ $row->product?->name }}</td>
                        <td>{{ $row->rate_percent }}٪</td>
                        <td>{{ $row->is_active ? 'بله' : 'خیر' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $rates->links() }}</div>
    </div>
</div>