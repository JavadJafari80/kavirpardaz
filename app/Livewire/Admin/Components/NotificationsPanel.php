<?php

namespace App\Livewire\Admin\Components;

use App\Models\UserNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * زنگ اعلان‌های هدر — نمایش اعلان‌های واقعی کاربر جاری
 */
class NotificationsPanel extends Component
{
    public bool $open = false;

    public function render()
    {
        $notifications = UserNotification::query()
            ->where('user_id', Auth::id())
            ->latest()
            ->limit(8)
            ->get();

        return view('livewire.admin.components.notifications-panel', [
            'notifications' => $notifications,
            'unreadCount' => UserNotification::query()
                ->where('user_id', Auth::id())
                ->where('is_read', false)
                ->count(),
        ]);
    }

    public function toggle(): void
    {
        $this->open = ! $this->open;
    }

    public function markRead(int $id): void
    {
        UserNotification::query()
            ->where('user_id', Auth::id())
            ->whereKey($id)
            ->update(['is_read' => true, 'read_at' => now()]);
    }

    public function markAllRead(): void
    {
        UserNotification::query()
            ->where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);
    }

    #[On('refresh-notifications')]
    public function refresh(): void
    {
        // بازرender خودکار با به‌روزرسانی propertyها
    }
}
