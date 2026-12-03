@section('title', 'کیف پول‌ها | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">کیف پول کاربران</h4>
                <p class="kp-page-subtitle">موجودی، مسدودی، دفترکل و تطبیق مانده‌ها</p>
            </div>
            <button type="button" wire:click="exportCsv" class="btn-kp-ghost">
                <i class="fas fa-file-csv"></i>
                <span>خروجی CSV</span>
            </button>
        </div>

        <div class="p-4">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3 border-b border-slate-100 pb-4 mb-4">
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="text-xs font-medium text-kp-text-500">تعداد کیف‌ها</div>
                    <div class="mt-1 text-lg font-bold text-kp-text-900">{{ number_format($totals['wallets']) }}</div>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="text-xs font-medium text-kp-text-500">مجموع قابل استفاده</div>
                    <div class="mt-1 text-lg font-bold text-emerald-700" dir="ltr">{{ number_format((float) $totals['available']) }}</div>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="text-xs font-medium text-kp-text-500">مجموع مسدود</div>
                    <div class="mt-1 text-lg font-bold text-kp-text-900" dir="ltr">{{ number_format((float) $totals['held']) }}</div>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="text-xs font-medium text-kp-text-500">تراکنش‌های تکمیل‌شده</div>
                    <div class="mt-1 text-lg font-bold text-kp-text-900">{{ number_format($totals['tx']) }}</div>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="text-xs font-medium text-kp-text-500">مغایرت تطبیق</div>
                    <div class="mt-1 text-lg font-bold {{ $totals['mismatches'] > 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ number_format($totals['mismatches']) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-5 border-b border-slate-100 pb-4 mb-4">
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو کاربر</label>
                    <input type="text" wire:model.live.debounce.400ms="search"
                           placeholder="نام، ایمیل، موبایل…"
                           class="w-full input-kp">
                </div>
                <div class="flex items-end">
                    <button type="button" wire:click="$refresh" class="w-full input-kp btn-kp-ghost">بازخوانی</button>
                </div>
                <div></div>
                <div></div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                    <tr class="border-b border-slate-100 text-kp-text-500">
                        <th class="px-3 py-2.5 text-right font-medium">کاربر</th>
                        <th class="px-3 py-2.5 text-right font-medium">قابل استفاده</th>
                        <th class="px-3 py-2.5 text-right font-medium">مسدود</th>
                        <th class="px-3 py-2.5 text-right font-medium">کل</th>
                        <th class="px-3 py-2.5 text-right font-medium"></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($wallets as $wallet)
                        <tr class="border-b border-slate-50 hover:bg-slate-50/80">
                            <td class="px-3 py-3">
                                <div class="font-semibold text-kp-text-900">{{ trim(($wallet->user?->name ?? '').' '.($wallet->user?->last_name ?? '')) ?: '—' }}</div>
                                <div class="mt-0.5 text-xs text-kp-text-500" dir="ltr">{{ $wallet->user?->phone ?: $wallet->user?->email }}</div>
                            </td>
                            <td class="px-3 py-3 tabular-nums" dir="ltr">{{ number_format((float) $wallet->available_balance) }}</td>
                            <td class="px-3 py-3 tabular-nums" dir="ltr">{{ number_format((float) $wallet->held_balance) }}</td>
                            <td class="px-3 py-3 font-semibold tabular-nums" dir="ltr">{{ number_format((float) $wallet->totalBalance()) }}</td>
                            <td class="px-3 py-3">
                                <a href="{{ route('admin.crm.wallets.show', $wallet) }}" class="btn-kp-ghost" style="padding:6px 10px;font-size:12px;">جزئیات</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-10 text-center text-kp-text-500">کیف پولی ثبت نشده است.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $wallets->links() }}</div>
        </div>
    </div>
</div>
