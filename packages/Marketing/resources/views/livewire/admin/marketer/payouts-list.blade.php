@section('title', 'تسویه بازاریابان')

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4">
        <div class="kp-page-header mb-4">
            <h4 class="kp-page-title">درخواست‌های تسویه</h4>
        </div>
        <div class="flex flex-wrap gap-2 mb-4">
            <input type="search" wire:model.live.debounce.400ms="search" class="border rounded-lg px-3 py-2 text-sm flex-1 min-w-[200px]" placeholder="جستجو…">
            <select wire:model.live="status" class="border rounded-lg px-3 py-2 text-sm">
                <option value="">همه</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <livewire:admin.marketer.tables.payouts-table :filters="$filters" :key="'amp-'.md5($filters['search'].'|'.$filters['status'])" />

        @if ($actingRequest)
            <div class="mt-4 p-4 border rounded-xl bg-slate-50">
                <h5 class="font-semibold mb-2">عملیات روی {{ $actingRequest->request_number }}</h5>
                <p class="text-sm text-slate-600 mb-3">{{ $actingRequest->marketer?->phone }} · {{ number_format((float) $actingRequest->amount) }} تومان · {{ $actingRequest->statusLabel() }}</p>
                <div class="flex flex-wrap gap-2 mb-3">
                    @if ($actingRequest->status === \Packages\Marketing\Models\MarketerPayoutRequest::STATUS_PENDING)
                        <button type="button" class="btn-kp-primary btn-sm" wire:click="approve({{ $actingRequest->id }})">تأیید</button>
                    @endif
                    @if (in_array($actingRequest->status, [\Packages\Marketing\Models\MarketerPayoutRequest::STATUS_PENDING, \Packages\Marketing\Models\MarketerPayoutRequest::STATUS_APPROVED], true))
                        <button type="button" class="btn-kp-ghost btn-sm" wire:click="$set('actingId', {{ $actingRequest->id }})">فرم پرداخت</button>
                    @endif
                </div>
                @if (in_array($actingRequest->status, [\Packages\Marketing\Models\MarketerPayoutRequest::STATUS_PENDING, \Packages\Marketing\Models\MarketerPayoutRequest::STATUS_APPROVED], true))
                    <div class="grid gap-2 mb-3">
                        <input type="text" wire:model="payment_tracking_code" class="w-full border rounded-lg p-2 text-sm" placeholder="شماره پیگیری پرداخت">
                        <input type="number" wire:model="paid_amount" class="w-full border rounded-lg p-2 text-sm" placeholder="مبلغ پرداخت (اختیاری)">
                        <textarea wire:model="notes" rows="2" class="w-full border rounded-lg p-2 text-sm" placeholder="یادداشت"></textarea>
                        <button type="button" class="btn-kp-primary btn-sm" wire:click="markPaid({{ $actingRequest->id }})">ثبت پرداخت</button>
                    </div>
                    <div class="grid gap-2">
                        <textarea wire:model="reason" rows="2" class="w-full border rounded-lg p-2 text-sm" placeholder="دلیل رد"></textarea>
                        <button type="button" class="btn-kp-ghost btn-sm" wire:click="reject({{ $actingRequest->id }})">رد درخواست</button>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
