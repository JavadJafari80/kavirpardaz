<?php

namespace Packages\Account\Http\Livewire;

use App\Models\UserNotification;
use App\Services\Account\AccountService;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

class NotificationsCenter extends AccountPage
{
    use WithPagination;

    /** لینک مرتبط هر اعلان بر اساس نوع — فقط صفحات واقعی پنل کاربری */
    private const LINKS = [
        'payment_confirmed' => ['route' => 'account.payments', 'label' => 'مشاهده پرداخت‌ها'],
        'payment_failed' => ['route' => 'account.payments', 'label' => 'مشاهده پرداخت‌ها'],
        'reservation_created' => ['route' => 'account.consultations', 'label' => 'مشاهده جلسات'],
        'reservation_confirmed' => ['route' => 'account.consultations', 'label' => 'مشاهده جلسات'],
        'reservation_rescheduled' => ['route' => 'account.consultations', 'label' => 'مشاهده جلسات'],
        'reservation_cancelled' => ['route' => 'account.consultations', 'label' => 'مشاهده جلسات'],
        'session_completed' => ['route' => 'account.consultations', 'label' => 'مشاهده جلسات'],
        'reminder_24h' => ['route' => 'account.consultations', 'label' => 'مشاهده جلسات'],
        'reminder_1h' => ['route' => 'account.consultations', 'label' => 'مشاهده جلسات'],
        'order_status' => ['route' => 'account.orders', 'label' => 'مشاهده سفارش‌ها'],
    ];

    public function markRead(int $id): void
    {
        UserNotification::query()
            ->where('user_id', auth()->id())
            ->whereKey($id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);
    }

    public function markAllRead(): void
    {
        UserNotification::query()
            ->where('user_id', auth()->id())
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);
    }

    public function linkFor(UserNotification $notification): ?array
    {
        return self::LINKS[$notification->type] ?? null;
    }

    #[Title('اعلان‌ها | پنل کاربری')]
    public function render()
    {
        return view('livewire.account.notifications-center', [
            'notifications' => UserNotification::query()
                ->where('user_id', auth()->id())
                ->orderByDesc('created_at')
                ->paginate(10),
            'unreadCount' => UserNotification::query()
                ->where('user_id', auth()->id())
                ->where('is_read', false)
                ->count(),
        ]);
    }
}
