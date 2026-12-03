<div>
    <div class="kpa-m-head">
        <div>
            <h1>سفارش {{ $order->order_number }}</h1>
            <p class="kpa-m-lead">مذاکره: {{ $order->customer?->full_name }} · {{ $order->product?->name }}</p>
        </div>
        <div class="kpa-m-head__actions">
            <span class="kpa-m-badge">{{ $order->statusLabel() }}</span>
            @if ($order->canMarketerModify())
                <a href="{{ route('marketer.orders.edit', $order) }}" class="kpa-m-btn">ویرایش</a>
            @endif
            <a href="{{ route('marketer.orders') }}" class="kpa-m-btn kpa-m-btn--ghost">بازگشت</a>
        </div>
    </div>

    <div class="kpa-m-grid">
        <div class="kpa-m-card kpa-m-stat">
            <strong dir="ltr">{{ number_format((float) $order->final_amount) }}</strong>
            <span>مبلغ نهایی</span>
        </div>
        @if ($order->approved_amount)
            <div class="kpa-m-card kpa-m-stat">
                <strong dir="ltr">{{ number_format((float) $order->approved_amount) }}</strong>
                <span>مبلغ تأییدشده</span>
            </div>
        @endif
        @if ($order->commission)
            <div class="kpa-m-card kpa-m-stat">
                <strong dir="ltr">{{ number_format((float) $order->commission->commission_amount) }}</strong>
                <span>پورسانت ({{ $order->commission->rate_percent }}٪)</span>
            </div>
        @endif
    </div>

    @if ($order->marketer_notes)
        <div class="kpa-m-card" style="margin-bottom:1rem">
            <h2 style="margin:0 0 .5rem;font-size:1rem">یادداشت بازاریاب</h2>
            <p style="margin:0;line-height:1.8">{{ $order->marketer_notes }}</p>
        </div>
    @endif

    @if ($order->admin_notes)
        <div class="kpa-m-card" style="margin-bottom:1rem">
            <h2 style="margin:0 0 .5rem;font-size:1rem">یادداشت مدیر</h2>
            <p style="margin:0;line-height:1.8">{{ $order->admin_notes }}</p>
        </div>
    @endif

    @if ($order->status_reason)
        <div class="kpa-m-card" style="margin-bottom:1rem;border-color:#ef9a9a">
            <p style="margin:0;color:#b71c1c">دلیل: {{ $order->status_reason }}</p>
        </div>
    @endif

    @if ($order->isEditableByMarketer())
        <div class="kpa-m-card" style="margin-bottom:1rem">
            <h2 style="margin:0 0 .75rem;font-size:1rem">لغو پیش‌نویس</h2>
            <form wire:submit="cancel" class="kpa-m-form">
                <label>دلیل لغو <textarea wire:model="cancelReason" rows="2"></textarea></label>
                @error('cancelReason') <span style="color:#b71c1c;font-size:.8rem">{{ $message }}</span> @enderror
                <button type="submit" class="kpa-m-btn kpa-m-btn--ghost">لغو سفارش</button>
            </form>
        </div>
    @endif

    <div class="kpa-m-card">
        <h2 style="margin:0 0 .75rem;font-size:1rem">تاریخچه وضعیت</h2>
        <ul class="kpa-m-timeline">
            @foreach ($order->events as $event)
                <li style="padding:.6rem 0;border-bottom:1px solid #f0f4f2;font-size:.88rem">
                    <strong>{{ $statuses[$event->to_status] ?? $event->to_status }}</strong>
                    · {{ optional($event->created_at)->format('Y/m/d H:i') }}
                    @if ($event->note)
                        <div style="color:#5b6b66;margin-top:.2rem">{{ $event->note }}</div>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</div>