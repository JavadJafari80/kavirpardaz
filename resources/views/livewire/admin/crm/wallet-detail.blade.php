@section('title', 'جزئیات کیف پول | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <h4 class="kp-page-title">کیف پول #{{ $wallet->id }}</h4>
                <p class="kp-page-subtitle">
                    {{ trim(($wallet->user?->name ?? '').' '.($wallet->user?->last_name ?? '')) }}
                    — <span dir="ltr">{{ $wallet->user?->phone ?: $wallet->user?->email }}</span>
                </p>
            </div>
            <a href="{{ route('admin.crm.wallets') }}" class="btn-kp-ghost">
                <i class="fas fa-arrow-right"></i>
                <span>بازگشت</span>
            </a>
        </div>

        <div class="p-4">
            @if(session()->has('success'))
                <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
            @endif
            @if(session()->has('error'))
                <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 gap-3 md:grid-cols-3 border-b border-slate-100 pb-4 mb-4">
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="text-xs font-medium text-kp-text-500">قابل استفاده</div>
                    <div class="mt-1 text-xl font-bold text-kp-text-900" dir="ltr">{{ number_format((float) $wallet->available_balance) }}</div>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="text-xs font-medium text-kp-text-500">مسدودشده</div>
                    <div class="mt-1 text-xl font-bold text-kp-text-900" dir="ltr">{{ number_format((float) $wallet->held_balance) }}</div>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="text-xs font-medium text-kp-text-500">وضعیت تطبیق</div>
                    <div class="mt-2 text-sm font-bold {{ $mismatch ? 'text-red-600' : 'text-emerald-700' }}">
                        {{ $mismatch ? 'مغایرت دارد' : 'هم‌خوان با دفترکل' }}
                    </div>
                </div>
            </div>

            <div class="mb-5 rounded-xl border border-slate-100 p-4">
                <h5 class="mb-3 text-sm font-bold text-kp-text-900">تغییر دستی موجودی</h5>
                <form wire:submit="submitManual" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="form-label">نوع</label>
                        <select wire:model="manualDirection" class="w-full input-kp select-kp">
                            <option value="credit">افزایش (credit)</option>
                            <option value="debit">کسر (debit)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">مبلغ (تومان)</label>
                        <input type="number" wire:model="manualAmount" class="w-full input-kp @error('manualAmount') field-error @enderror" min="1" step="1000" dir="ltr">
                        @error('manualAmount') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="form-label">دلیل (اجباری)</label>
                        <textarea wire:model="manualReason" class="w-full input-kp @error('manualReason') field-error @enderror" rows="2"></textarea>
                        @error('manualReason') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2 flex items-start gap-2">
                        <input type="checkbox" wire:model="confirmManual" id="confirmManual" class="mt-1">
                        <label for="confirmManual" class="text-sm text-kp-text-700">عملیات را تأیید می‌کنم؛ تراکنش برگشت‌ناپذیر در دفترکل ثبت می‌شود.</label>
                    </div>
                    @error('confirmManual') <p class="error-text md:col-span-2">{{ $message }}</p> @enderror
                    <div class="md:col-span-2">
                        <button type="submit" class="btn-kp-primary">
                            <i class="fas fa-check"></i>
                            <span>ثبت تراکنش دستی</span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                    <tr class="border-b border-slate-100 text-kp-text-500">
                        <th class="px-3 py-2.5 text-right font-medium">زمان</th>
                        <th class="px-3 py-2.5 text-right font-medium">نوع</th>
                        <th class="px-3 py-2.5 text-right font-medium">مبلغ</th>
                        <th class="px-3 py-2.5 text-right font-medium">بعد</th>
                        <th class="px-3 py-2.5 text-right font-medium">شرح</th>
                        <th class="px-3 py-2.5 text-right font-medium">کلید</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($transactions as $tx)
                        <tr class="border-b border-slate-50 hover:bg-slate-50/80">
                            <td class="px-3 py-3 whitespace-nowrap" dir="ltr">{{ optional($tx->completed_at ?? $tx->created_at)->format('Y-m-d H:i') }}</td>
                            <td class="px-3 py-3">{{ $tx->typeLabel() }}</td>
                            <td class="px-3 py-3 tabular-nums {{ $tx->isCredit() ? 'text-emerald-700' : 'text-red-600' }}" dir="ltr">
                                {{ $tx->isCredit() ? '+' : '-' }}{{ number_format((float) $tx->amount) }}
                            </td>
                            <td class="px-3 py-3 tabular-nums" dir="ltr">{{ number_format((float) $tx->balance_after) }}</td>
                            <td class="px-3 py-3 text-kp-text-700">{{ $tx->description }}</td>
                            <td class="px-3 py-3 text-xs text-kp-text-500" dir="ltr">{{ $tx->idempotency_key }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-10 text-center text-kp-text-500">تراکنشی نیست.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $transactions->links() }}</div>
        </div>
    </div>
</div>
