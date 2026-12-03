<?php

namespace App\Services\Hardware;

use Packages\Sales\Models\Order;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Log;

class HardwareInventoryCoordinator
{
    public function __construct(private StockReservationService $reservations) {}

    public function onOrderPaid(Order $order): void
    {
        if ($order->source !== Order::SOURCE_HARDWARE) {
            return;
        }

        try {
            $ok = $this->reservations->commitForOrder($order);
            if (! $ok) {
                $this->notifyAdmins($order, 'کسر موجودی پس از پرداخت ناموفق بود.');
            }
        } catch (\Throwable $e) {
            Log::error('hardware inventory commit failed', [
                'order' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
            $order->update(['inventory_commit_status' => 'failed']);
            $this->notifyAdmins($order, $e->getMessage());
        }
    }

    private function notifyAdmins(Order $order, string $message): void
    {
        $admins = User::query()
            ->whereHas('roles', fn ($q) => $q->where('role_type', '!=', 'user'))
            ->get();

        foreach ($admins as $admin) {
            UserNotification::create([
                'user_id' => $admin->id,
                'type' => 'inventory_commit_failed',
                'title' => 'خطای موجودی سخت‌افزار',
                'message' => 'سفارش '.$order->order_number.': '.$message,
                'data' => ['order_number' => $order->order_number],
            ]);
        }
    }
}
