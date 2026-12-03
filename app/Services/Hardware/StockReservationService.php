<?php

namespace App\Services\Hardware;

use App\Models\Hardware\HwInventoryMovement;
use App\Models\Hardware\HwInventoryStock;
use App\Models\Hardware\HwProduct;
use App\Models\Hardware\HwStockReservation;
use App\Models\Hardware\HwWarehouse;
use Packages\Sales\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockReservationService
{
    public function __construct(private HardwareInventoryService $inventory) {}

    public function reserveForOrder(Order $order): void
    {
        if ($order->source !== Order::SOURCE_HARDWARE) {
            return;
        }

        DB::transaction(function () use ($order) {
            $warehouse = HwWarehouse::defaultWarehouse();
            $ttl = (int) config('hardware.reservation_ttl_minutes', 30);

            foreach ($order->items()->where('line_kind', 'hardware_product')->get() as $item) {
                $meta = $item->metadata ?? [];
                $productId = (int) ($meta['product_id'] ?? 0);
                $variationId = isset($meta['variation_id']) ? (int) $meta['variation_id'] : null;
                $product = HwProduct::find($productId);
                if (! $product || ! $product->manage_stock) {
                    continue;
                }

                $stock = $this->inventory->ensureStockRow($product, $variationId, $warehouse);
                $stock = HwInventoryStock::query()->whereKey($stock->id)->lockForUpdate()->first();

                if ($stock->sellable() < $item->quantity && ! $product->allow_backorder) {
                    throw ValidationException::withMessages([
                        'stock' => 'موجودی «'.$product->name.'» کافی نیست.',
                    ]);
                }

                $stock->update(['quantity_reserved' => $stock->quantity_reserved + $item->quantity]);

                HwStockReservation::create([
                    'order_id' => $order->id,
                    'warehouse_id' => $warehouse->id,
                    'product_id' => $product->id,
                    'variation_id' => $variationId,
                    'quantity' => $item->quantity,
                    'status' => HwStockReservation::STATUS_ACTIVE,
                    'expires_at' => now()->addMinutes($ttl),
                ]);
            }
        });
    }

    public function syncReservationsForUnpaidOrder(Order $order): void
    {
        if ($order->source !== Order::SOURCE_HARDWARE || $order->payment_status === Order::PAYMENT_PAID) {
            return;
        }

        $active = HwStockReservation::query()
            ->where('order_id', $order->id)
            ->where('status', HwStockReservation::STATUS_ACTIVE)
            ->get();

        if ($active->isEmpty()) {
            $this->reserveForOrder($order);

            return;
        }

        $ttl = (int) config('hardware.reservation_ttl_minutes', 30);
        HwStockReservation::query()
            ->where('order_id', $order->id)
            ->where('status', HwStockReservation::STATUS_ACTIVE)
            ->update(['expires_at' => now()->addMinutes($ttl)]);
    }

    public function commitForOrder(Order $order): bool
    {
        if ($order->source !== Order::SOURCE_HARDWARE) {
            return true;
        }

        return DB::transaction(function () use ($order) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if ($order->inventory_commit_status === 'committed') {
                return true;
            }

            $reservations = HwStockReservation::query()
                ->where('order_id', $order->id)
                ->where('status', HwStockReservation::STATUS_ACTIVE)
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $stock = HwInventoryStock::query()
                    ->where('warehouse_id', $reservation->warehouse_id)
                    ->where('product_id', $reservation->product_id)
                    ->where(function ($q) use ($reservation) {
                        $reservation->variation_id
                            ? $q->where('variation_id', $reservation->variation_id)
                            : $q->whereNull('variation_id');
                    })
                    ->lockForUpdate()
                    ->first();

                if (! $stock || $stock->quantity_on_hand < $reservation->quantity || $stock->quantity_reserved < $reservation->quantity) {
                    $order->update(['inventory_commit_status' => 'failed']);

                    return false;
                }

                $stock->update([
                    'quantity_on_hand' => $stock->quantity_on_hand - $reservation->quantity,
                    'quantity_reserved' => $stock->quantity_reserved - $reservation->quantity,
                ]);

                HwInventoryMovement::create([
                    'warehouse_id' => $stock->warehouse_id,
                    'product_id' => $reservation->product_id,
                    'variation_id' => $reservation->variation_id,
                    'movement_type' => 'sale',
                    'quantity_delta' => -$reservation->quantity,
                    'quantity_after' => $stock->quantity_on_hand,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'reason' => 'فروش سخت‌افزار',
                ]);

                $product = HwProduct::find($reservation->product_id);
                if ($product) {
                    $product->update([
                        'stock_qty' => $stock->quantity_on_hand,
                        'stock_status' => $stock->quantity_on_hand > 0 ? HwProduct::STOCK_IN : HwProduct::STOCK_OUT,
                        'sales_count' => $product->sales_count + $reservation->quantity,
                    ]);
                }

                $reservation->update(['status' => HwStockReservation::STATUS_COMMITTED]);
            }

            $order->update(['inventory_commit_status' => 'committed']);

            return true;
        });
    }

    public function expireReservations(): int
    {
        $count = 0;
        HwStockReservation::query()
            ->where('status', HwStockReservation::STATUS_ACTIVE)
            ->where('expires_at', '<', now())
            ->orderBy('id')
            ->chunkById(50, function ($rows) use (&$count) {
                foreach ($rows as $reservation) {
                    $order = $reservation->order;
                    if ($order && $order->payment_status === Order::PAYMENT_PAID) {
                        continue;
                    }

                    DB::transaction(function () use ($reservation, &$count) {
                        $stock = HwInventoryStock::query()
                            ->where('warehouse_id', $reservation->warehouse_id)
                            ->where('product_id', $reservation->product_id)
                            ->lockForUpdate()
                            ->first();

                        if ($stock) {
                            $stock->update([
                                'quantity_reserved' => max(0, $stock->quantity_reserved - $reservation->quantity),
                            ]);
                        }

                        $reservation->update(['status' => HwStockReservation::STATUS_EXPIRED]);
                        $count++;
                    });
                }
            });

        return $count;
    }

    public function releaseActiveForOrder(Order $order): void
    {
        if ($order->payment_status === Order::PAYMENT_PAID) {
            return;
        }

        DB::transaction(function () use ($order) {
            $rows = HwStockReservation::query()
                ->where('order_id', $order->id)
                ->where('status', HwStockReservation::STATUS_ACTIVE)
                ->lockForUpdate()
                ->get();

            foreach ($rows as $reservation) {
                $stock = HwInventoryStock::query()
                    ->where('warehouse_id', $reservation->warehouse_id)
                    ->where('product_id', $reservation->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($stock) {
                    $stock->update([
                        'quantity_reserved' => max(0, $stock->quantity_reserved - $reservation->quantity),
                    ]);
                }

                $reservation->update(['status' => HwStockReservation::STATUS_RELEASED]);
            }
        });
    }

    public function retryCommitForPaidOrder(Order $order): bool
    {
        if ($order->payment_status !== Order::PAYMENT_PAID) {
            return false;
        }

        $hasActive = HwStockReservation::query()
            ->where('order_id', $order->id)
            ->where('status', HwStockReservation::STATUS_ACTIVE)
            ->exists();

        if (! $hasActive) {
            $this->reserveForOrder($order);
        }

        return $this->commitForOrder($order);
    }
}
