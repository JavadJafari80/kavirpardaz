@section('title', 'بررسی سفارش بازاریاب')

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4 space-y-4">
        <div class="kp-page-header">
            <h4 class="kp-page-title">سفارش {{ $order->order_number }}</h4>
            <p class="kp-page-subtitle">{{ $order->marketer?->phone }} · {{ $order->customer?->full_name }} · {{ $order->product?->name }}</p>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="rounded-xl border p-3 bg-slate-50/70">
                <div class="text-xs text-kp-text-500">وضعیت</div>
                <div class="font-bold">{{ $order->statusLabel() }}</div>
            </div>
            <div class="rounded-xl border p-3 bg-slate-50/70">
                <div class="text-xs text-kp-text-500">مبلغ نهایی</div>
                <div class="font-bold" dir="ltr">{{ number_format((float) $order->final_amount) }}</div>
            </div>
            @if ($order->commission)
                <div class="rounded-xl border p-3 bg-slate-50/70">
                    <div class="text-xs text-kp-text-500">پورسانت</div>
                    <div class="font-bold" dir="ltr">{{ number_format((float) $order->commission->commission_amount) }}</div>
                </div>
            @endif
        </div>

        @if ($order->selection_snapshot)
            <details class="border rounded-lg p-3 text-sm">
                <summary class="cursor-pointer font-medium">نمایش پیکربندی / اسنپ‌شات</summary>
                <pre class="mt-2 text-xs overflow-auto max-h-64 bg-slate-50 p-2 rounded" dir="ltr">@json($order->selection_snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)</pre>
            </details>
        @endif

        @if (in_array($order->status, [\Packages\Marketing\Models\MarketerOrder::STATUS_SUBMITTED, \Packages\Marketing\Models\MarketerOrder::STATUS_UNDER_REVIEW], true))
            <div class="grid md:grid-cols-2 gap-4">
                <div class="space-y-2">
                    <label class="block text-sm">مبلغ تأییدشده</label>
                    <input type="number" wire:model="approved_amount" class="border rounded-lg px-3 py-2 w-full text-sm" dir="ltr">
                    <label class="block text-sm">یادداشت مدیر</label>
                    <textarea wire:model="admin_notes" rows="3" class="border rounded-lg px-3 py-2 w-full text-sm"></textarea>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn-kp-primary btn-sm" wire:click="markUnderReview">در حال بررسی</button>
                        <button type="button" class="btn-kp-primary btn-sm" wire:click="approve">تأیید فروش</button>
                    </div>
                </div>
                <div class="space-y-2">
                    <label class="block text-sm">دلیل رد / بازگشت / لغو</label>
                    <textarea wire:model="reason" rows="3" class="border rounded-lg px-3 py-2 w-full text-sm"></textarea>
                    @error('reason') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn-kp-ghost btn-sm" wire:click="returnToDraft">بازگشت به پیش‌نویس</button>
                        <button type="button" class="btn-kp-ghost btn-sm" wire:click="reject">رد</button>
                        <button type="button" class="btn-kp-ghost btn-sm" wire:click="cancel">لغو</button>
                    </div>
                </div>
            </div>
        @endif

        <div>
            <h5 class="font-semibold mb-2">رویدادها</h5>
            <ul class="text-sm space-y-1">
                @foreach ($order->events as $event)
                    <li class="border-b border-slate-50 py-1">
                        {{ $statuses[$event->to_status] ?? $event->to_status }}
                        — {{ optional($event->created_at)->format('Y/m/d H:i') }}
                        @if ($event->note) <span class="text-kp-text-500">({{ $event->note }})</span> @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>