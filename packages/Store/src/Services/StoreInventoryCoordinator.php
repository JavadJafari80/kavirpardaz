<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreOrder;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Log;

class StoreInventoryCoordinator
{
    public function __construct(private StoreStockReservationService $reservations) {}

    public function notifyConflict(StoreOrder $order, string $message): void
    {
        $this->notifyAdmins($order, $message);
    }

    public function onOrderPaid(StoreOrder $order): void
    {
        try {
            $ok = $this->reservations->commitForOrder($order);
            if (! $ok) {
                $this->notifyAdmins($order, 'کسر موجودی پس از پرداخت ناموفق بود.');
            }
        } catch (\Throwable $e) {
            Log::error('store inventory commit failed', [
                'order' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
            $order->update(['inventory_commit_status' => 'failed']);
            $this->notifyAdmins($order, $e->getMessage());
        }
    }

    private function notifyAdmins(StoreOrder $order, string $message): void
    {
        $admins = User::query()
            ->whereHas('roles', fn ($q) => $q->where('role_type', '!=', 'user'))
            ->get();

        foreach ($admins as $admin) {
            UserNotification::create([
                'user_id' => $admin->id,
                'type' => 'inventory_commit_failed',
                'title' => 'خطای موجودی فروشگاه',
                'message' => 'سفارش '.$order->order_number.': '.$message,
                'data' => ['order_number' => $order->order_number],
            ]);
        }
    }
}
