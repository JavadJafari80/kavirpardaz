<div class="kp-bell-wrap"
     @click.outside="$wire.set('open', false)"
     wire:poll.90s="refresh">
    <button type="button" class="kp-bell-btn" @click="$wire.toggle()" aria-label="اعلان‌ها" wire:key="bell-btn">
        <i class="far fa-bell"></i>
        @if($unreadCount > 0)
            <span class="kp-bell-dot">{{ \App\Helpers\FormatHelper::faNum(min($unreadCount, 9)) }}{{ $unreadCount > 9 ? '+' : '' }}</span>
        @endif
    </button>

    <div class="kp-bell-menu" x-cloak wire:show="open" wire:key="bell-menu">
        <div class="kp-bell-menu__head">
            <span>اعلان‌ها</span>
            @if($unreadCount > 0)
                <button type="button" wire:click="markAllRead">علامت‌گذاری همه به‌عنوان خوانده‌شده</button>
            @endif
        </div>

        <div class="kp-bell-list">
            @if($notifications->isEmpty())
                <div class="kp-mini-empty">
                    <i class="far fa-bell"></i>
                    <span>اعلان جدیدی وجود ندارد</span>
                </div>
            @else
                @foreach($notifications as $notification)
                    <div class="kp-bell-item {{ $notification->is_read ? '' : 'is-unread' }}"
                         wire:key="notif-{{ $notification->id }}"
                         @if(! $notification->is_read) @click="$wire.markRead({{ $notification->id }})" role="button" @endif>
                        <span class="kp-bell-item__icon">
                            <i class="fas fa-{{ match($notification->type ?? 'system') {
                                'payment_success' => 'circle-check',
                                'payment_failed' => 'circle-xmark',
                                'order' => 'shopping-cart',
                                default => 'bell',
                            } }}"></i>
                        </span>
                        <span style="min-width:0;flex:1;">
                            <span class="kp-bell-item__title">{{ $notification->title }}</span>
                            @if($notification->message)
                                <span class="kp-bell-item__msg">{{ $notification->message }}</span>
                            @endif
                            <span class="kp-bell-item__time">{{ \App\Helpers\FormatHelper::faDateTime($notification->created_at) }}</span>
                        </span>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
