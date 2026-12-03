<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreInventoryMovement;
use Packages\Store\Models\StoreInventoryStock;
use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreStockReservation;
use Packages\Store\Models\StoreWarehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreStockReservationService
{
    public function __construct(private StoreInventoryService $inventory) {}

    public function reserveForOrder(StoreOrder $order): void
    {
        DB::transaction(function () use ($order) {
            $warehouse = StoreWarehouse::defaultWarehouse();
            $ttl = (int) config('store.reservation_ttl_minutes', 30);

            foreach ($order->items as $item) {
                $productId = (int) ($item->product_id ?: ($item->metadata['product_id'] ?? 0));
                $variationId = $item->variation_id
                    ? (int) $item->variation_id
                    : (isset($item->metadata['variation_id']) ? (int) $item->metadata['variation_id'] : null);
                $product = StoreProduct::find($productId);
                if (! $product || ! $product->manage_stock) {
                    continue;
                }

                $stock = $this->inventory->ensureStockRow($product, $variationId, $warehouse);
                $stock = StoreInventoryStock::query()->whereKey($stock->id)->lockForUpdate()->first();

                if ($stock->sellable() < $item->quantity && ! $product->allow_backorder) {
                    throw ValidationException::withMessages([
                        'stock' => 'موجودی «'.$product->name.'» کافی نیست.',
                    ]);
                }

                $stock->update(['quantity_reserved' => $stock->quantity_reserved + $item->quantity]);

                StoreStockReservation::create([
                    'store_order_id' => $order->id,
                    'warehouse_id' => $warehouse->id,
                    'product_id' => $product->id,
                    'variation_id' => $variationId,
                    'quantity' => $item->quantity,
                    'status' => StoreStockReservation::STATUS_ACTIVE,
                    'expires_at' => now()->addMinutes($ttl),
                ]);
            }
        });
    }

    public function syncReservationsForUnpaidOrder(StoreOrder $order): void
    {
        if ($order->payment_status === StoreOrder::PAYMENT_PAID) {
            return;
        }

        $active = StoreStockReservation::query()
            ->where('store_order_id', $order->id)
            ->where('status', StoreStockReservation::STATUS_ACTIVE)
            ->exists();

        if (! $active) {
            $this->reserveForOrder($order);

            return;
        }

        $ttl = (int) config('store.reservation_ttl_minutes', 30);
        StoreStockReservation::query()
            ->where('store_order_id', $order->id)
            ->where('status', StoreStockReservation::STATUS_ACTIVE)
            ->update(['expires_at' => now()->addMinutes($ttl)]);
    }

    public function commitForOrder(StoreOrder $order): bool
    {
        return DB::transaction(function () use ($order) {
            $order = StoreOrder::query()->whereKey($order->id)->lockForUpdate()->first();

            if ($order->inventory_commit_status === 'committed') {
                return true;
            }

            $reservations = StoreStockReservation::query()
                ->where('store_order_id', $order->id)
                ->where('status', StoreStockReservation::STATUS_ACTIVE)
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $stock = StoreInventoryStock::query()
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

                StoreInventoryMovement::create([
                    'warehouse_id' => $stock->warehouse_id,
                    'product_id' => $reservation->product_id,
                    'variation_id' => $reservation->variation_id,
                    'movement_type' => 'sale',
                    'quantity_delta' => -$reservation->quantity,
                    'quantity_after' => $stock->quantity_on_hand,
                    'reference_type' => StoreOrder::class,
                    'reference_id' => $order->id,
                    'reason' => 'فروش فروشگاه سخت‌افزار',
                ]);

                $product = StoreProduct::find($reservation->product_id);
                if ($product) {
                    $product->update([
                        'stock_qty' => $stock->quantity_on_hand,
                        'stock_status' => $stock->quantity_on_hand > 0 ? StoreProduct::STOCK_IN : StoreProduct::STOCK_OUT,
                        'sales_count' => $product->sales_count + $reservation->quantity,
                    ]);
                }

                $reservation->update(['status' => StoreStockReservation::STATUS_COMMITTED]);
            }

            $order->update(['inventory_commit_status' => 'committed']);

            return true;
        });
    }

    public function expireReservations(): int
    {
        $count = 0;
        StoreStockReservation::query()
            ->where('status', StoreStockReservation::STATUS_ACTIVE)
            ->where('expires_at', '<', now())
            ->orderBy('id')
            ->chunkById(50, function ($rows) use (&$count) {
                foreach ($rows as $reservation) {
                    $order = StoreOrder::find($reservation->store_order_id);
                    if ($order && $order->payment_status === StoreOrder::PAYMENT_PAID) {
                        continue;
                    }

                    DB::transaction(function () use ($reservation, &$count) {
                        $stock = StoreInventoryStock::query()
                            ->where('warehouse_id', $reservation->warehouse_id)
                            ->where('product_id', $reservation->product_id)
                            ->lockForUpdate()
                            ->first();

                        if ($stock) {
                            $stock->update([
                                'quantity_reserved' => max(0, $stock->quantity_reserved - $reservation->quantity),
                            ]);
                        }

                        $reservation->update(['status' => StoreStockReservation::STATUS_EXPIRED]);
                        $count++;
                    });
                }
            });

        return $count;
    }

    public function releaseActiveForOrder(StoreOrder $order): void
    {
        if ($order->payment_status === StoreOrder::PAYMENT_PAID) {
            return;
        }

        DB::transaction(function () use ($order) {
            $rows = StoreStockReservation::query()
                ->where('store_order_id', $order->id)
                ->where('status', StoreStockReservation::STATUS_ACTIVE)
                ->lockForUpdate()
                ->get();

            foreach ($rows as $reservation) {
                $stock = StoreInventoryStock::query()
                    ->where('warehouse_id', $reservation->warehouse_id)
                    ->where('product_id', $reservation->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($stock) {
                    $stock->update([
                        'quantity_reserved' => max(0, $stock->quantity_reserved - $reservation->quantity),
                    ]);
                }

                $reservation->update(['status' => StoreStockReservation::STATUS_RELEASED]);
            }
        });
    }

    public function retryCommitForPaidOrder(StoreOrder $order): bool
    {
        if ($order->payment_status !== StoreOrder::PAYMENT_PAID) {
            return false;
        }

        $hasActive = StoreStockReservation::query()
            ->where('store_order_id', $order->id)
            ->where('status', StoreStockReservation::STATUS_ACTIVE)
            ->exists();

        if (! $hasActive) {
            $this->reserveForOrder($order);
        }

        return $this->commitForOrder($order);
    }
}
