@section('title', 'گزارش بازاریابان')

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4 space-y-4">
        <div class="kp-page-header">
            <h4 class="kp-page-title">گزارش عملکرد</h4>
        </div>

        <div class="flex flex-wrap gap-2 items-end">
            <label class="text-sm">از <input type="date" wire:model.live="from" class="border rounded-lg px-2 py-1"></label>
            <label class="text-sm">تا <input type="date" wire:model.live="to" class="border rounded-lg px-2 py-1"></label>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
            @foreach ([
                'orders' => 'سفارش در بازه',
                'orders_approved' => 'تأییدشده',
                'sales' => 'فروش',
                'commissions' => 'پورسانت',
                'customers' => 'مشتری جدید',
                'payouts_paid' => 'تسویه پرداخت‌شده',
            ] as $key => $label)
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="text-xs text-kp-text-500">{{ $label }}</div>
                    <div class="mt-1 text-lg font-bold" dir="ltr">{{ number_format((float) ($rangeStats[$key] ?? 0)) }}</div>
                </div>
            @endforeach
        </div>

        <h5 class="font-semibold">پربازده‌ترین بازاریاب‌ها (فروش)</h5>
        <table class="w-full text-sm text-right">
            <thead class="border-b text-kp-text-500">
                <tr>
                    <th class="py-2">بازاریاب</th>
                    <th>تعداد سفارش</th>
                    <th>فروش</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($topMarketers as $row)
                    <tr class="border-b border-slate-50">
                        <td class="py-2">{{ $row->marketer?->phone ?? $row->marketer_user_id }}</td>
                        <td>{{ $row->orders_count }}</td>
                        <td dir="ltr">{{ number_format((float) $row->sales_total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">داده‌ای نیست.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>