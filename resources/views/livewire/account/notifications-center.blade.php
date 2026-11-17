<!--acc-root-->
<div>
@php use App\Helpers\FormatHelper; @endphp

@include('livewire.account.partials.page-head', [
    'title' => 'اعلان‌ها و پیام‌ها',
    'subtitle' => 'اعلان‌های سفارش‌ها، پرداخت‌ها و جلسات مشاوره شما',
    'actions' => $unreadCount > 0
        ? '<button type="button" wire:click="markAllRead" class="acc-btn acc-btn--ghost"><i class="fas fa-check-double"></i> خواندن همه</button>'
        : null,
])

<div class="acc-card">
    @if($notifications->isEmpty())
        <div class="acc-empty">
            <i class="far fa-bell"></i>
            <span>اعلانی وجود ندارد.</span>
        </div>
    @else
        <ul style="list-style:none;margin:0;padding:0;">
            @foreach($notifications as $notification)
                @php $link = $this->linkFor($notification); @endphp
                <li style="display:flex;gap:12px;padding:13px 18px;border-bottom:1px solid #EFF2EF;{{ $notification->is_read ? '' : 'background:#FDFBF4;' }}">
                    <span style="display:grid;place-items:center;width:36px;height:36px;flex:0 0 36px;border-radius:9px;background:{{ $notification->is_read ? '#EEF0EF' : '#E8F1EE' }};color:{{ $notification->is_read ? '#6E7972' : '#245F4F' }};font-size:13px;">
                        <i class="fas fa-{{ match($notification->type) {
                            'payment_confirmed' => 'circle-check',
                            'payment_failed' => 'circle-xmark',
                            'reservation_created', 'reservation_confirmed', 'reservation_rescheduled' => 'calendar-check',
                            'reservation_cancelled' => 'calendar-xmark',
                            'session_completed' => 'graduation-cap',
                            'reminder_24h', 'reminder_1h' => 'clock',
                            'order_status' => 'cart-shopping',
                            default => 'bell',
                        } }}"></i>
                    </span>
                    <span style="flex:1;min-width:0;">
                        <span style="font-size:12.5px;font-weight:700;display:flex;align-items:center;gap:7px;flex-wrap:wrap;">
                            {{ $notification->title }}
                            @if(! $notification->is_read)
                                <span class="acc-badge acc-badge--gold" style="font-size:9px;">جدید</span>
                            @endif
                        </span>
                        <span style="display:block;font-size:12px;color:#758078;margin-top:4px;line-height:1.9;">{{ $notification->message }}</span>
                        <span style="display:flex;align-items:center;gap:12px;margin-top:6px;flex-wrap:wrap;">
                            <span style="font-size:10px;color:#9AA69D;">{{ FormatHelper::faDateTime($notification->created_at) }}</span>
                            @if(! $notification->is_read)
                                <button type="button" wire:click="markRead({{ $notification->id }})" style="border:none;background:none;font-family:inherit;font-size:10.5px;color:#1D5948;cursor:pointer;font-weight:700;padding:0;">علامت‌گذاری خوانده‌شده</button>
                            @endif
                            @if($link)
                                <a href="{{ route($link['route']) }}" style="font-size:10.5px;color:#92701F;text-decoration:none;font-weight:700;">{{ $link['label'] }} ←</a>
                            @endif
                        </span>
                    </span>
                </li>
            @endforeach
        </ul>
    @endif

    <div style="padding:12px 18px;">
        {{ $notifications->links('vendor.pagination.kpa') }}
    </div>
</div>

</div>
