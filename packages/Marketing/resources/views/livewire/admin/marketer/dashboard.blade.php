@section('title', 'بازاریابان | داشبورد')

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden p-4">
        <div class="kp-page-header mb-4">
            <h4 class="kp-page-title">داشبورد همکاری در فروش</h4>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            @foreach ([
                'marketers_approved' => 'بازاریاب تأییدشده',
                'marketers_pending' => 'در انتظار تأیید',
                'customers_total' => 'مشتریان بازاریابی',
                'orders_total' => 'کل سفارش‌ها',
                'orders_approved' => 'سفارش تأییدشده',
                'sales_total' => 'فروش تأییدشده',
                'commissions_total' => 'پورسانت',
                'payouts_pending' => 'تسویه در انتظار',
            ] as $key => $label)
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="text-xs text-kp-text-500">{{ $label }}</div>
                    <div class="mt-1 text-lg font-bold text-kp-text-900" @if(str_contains($key, 'sales') || str_contains($key, 'commission')) dir="ltr" @endif>
                        {{ is_numeric($stats[$key] ?? '') ? number_format((float) $stats[$key]) : number_format((int) ($stats[$key] ?? 0)) }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>