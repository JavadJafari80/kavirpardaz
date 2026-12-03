<?php

namespace App\Services\Hardware;

use App\Models\Hardware\HwOrderShipment;
use App\Models\Hardware\HwOrderStatusHistory;
use Packages\Sales\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HardwareShipmentService
{
    public function __construct(private HardwareAccessService $access) {}

    public function markShipped(HwOrderShipment $shipment, ?string $trackingCode, $user): HwOrderShipment
    {
        $this->access->assertCanAccess($user, 'admin/hardware/orders');

        return DB::transaction(function () use ($shipment, $trackingCode, $user) {
            $order = $shipment->order;
            $from = $order->status;

            $shipment->update([
                'status' => 'shipped',
                'tracking_code' => $trackingCode ?: $shipment->tracking_code,
                'shipped_at' => now(),
            ]);

            $order->update([
                'fulfillment_status' => Order::FULFILLMENT_PROCESSING,
                'status' => $order->canTransitionTo(Order::STATUS_PROCESSING) ? Order::STATUS_PROCESSING : $order->status,
            ]);

            HwOrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $order->status,
                'user_id' => $user->id,
                'note' => 'ارسال مرسوله',
            ]);

            return $shipment->fresh();
        });
    }

    public function markDelivered(HwOrderShipment $shipment, $user): HwOrderShipment
    {
        $this->access->assertCanAccess($user, 'admin/hardware/orders');

        if ($shipment->status !== 'shipped') {
            throw ValidationException::withMessages(['shipment' => 'فقط مرسوله ارسال‌شده قابل تحویل است.']);
        }

        return DB::transaction(function () use ($shipment, $user) {
            $order = $shipment->order;
            $from = $order->status;

            $shipment->update([
                'status' => 'delivered',
                'delivered_at' => now(),
            ]);

            $order->update([
                'fulfillment_status' => Order::FULFILLMENT_COMPLETED,
                'status' => $order->canTransitionTo(Order::STATUS_COMPLETED) ? Order::STATUS_COMPLETED : $order->status,
            ]);

            HwOrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $order->status,
                'user_id' => $user->id,
                'note' => 'تحویل مرسوله',
            ]);

            return $shipment->fresh();
        });
    }
}
