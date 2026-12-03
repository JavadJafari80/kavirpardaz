<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreOrderShipment;
use Packages\Store\Models\StoreOrderStatusHistory;
use Packages\Store\Models\StoreOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreShipmentService
{
    public function __construct(private StoreAccessService $access) {}

    public function markShipped(StoreOrderShipment $shipment, ?string $trackingCode, $user): StoreOrderShipment
    {
        $this->access->assertCanAccess($user, 'admin/store/orders');

        return DB::transaction(function () use ($shipment, $trackingCode, $user) {
            $order = $shipment->order;
            $from = $order->status;

            $shipment->update([
                'status' => 'shipped',
                'tracking_code' => $trackingCode ?: $shipment->tracking_code,
                'shipped_at' => now(),
            ]);

            $order->update([
                'fulfillment_status' => StoreOrder::FULFILLMENT_PROCESSING,
                'status' => $order->canTransitionTo(StoreOrder::STATUS_PROCESSING) ? StoreOrder::STATUS_PROCESSING : $order->status,
            ]);

            StoreOrderStatusHistory::create([
                'store_order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $order->status,
                'user_id' => $user->id,
                'note' => 'ارسال مرسوله',
            ]);

            return $shipment->fresh();
        });
    }

    public function markDelivered(StoreOrderShipment $shipment, $user): StoreOrderShipment
    {
        $this->access->assertCanAccess($user, 'admin/store/orders');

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
                'fulfillment_status' => StoreOrder::FULFILLMENT_COMPLETED,
                'status' => $order->canTransitionTo(StoreOrder::STATUS_COMPLETED) ? StoreOrder::STATUS_COMPLETED : $order->status,
            ]);

            StoreOrderStatusHistory::create([
                'store_order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $order->status,
                'user_id' => $user->id,
                'note' => 'تحویل مرسوله',
            ]);

            return $shipment->fresh();
        });
    }
}
