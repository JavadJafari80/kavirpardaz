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

    /**
     * @return list<array{item_id: int, name: string, on_hand: int, quantity: int, message: string}>
     */
    public function stockIssues(StoreOrder $order): array
    {
        $order->loadMissing('items');
        $warehouse = StoreWarehouse::defaultWarehouse();
        $issues = [];

        foreach ($order->items as $item) {
            $productId = (int) ($item->product_id ?: ($item->metadata['product_id'] ?? 0));
            $variationId = $item->variation_id
                ? (int) $item->variation_id
                : (isset($item->metadata['variation_id']) ? (int) $item->metadata['variation_id'] : null);
            $name = (string) ($item->product_name_snapshot ?: 'محصول');
            $quantity = (int) $item->quantity;
            $product = $productId > 0 ? StoreProduct::query()->find($productId) : null;

            if ($product && ! $product->manage_stock) {
                continue;
            }

            $onHand = 0;
            if ($product) {
                $stock = $this->inventory->ensureStockRow($product, $variationId, $warehouse);
                $onHand = (int) $stock->quantity_on_hand;
            }

            if ($onHand <= 0) {
                $issues[] = [
                    'item_id' => (int) $item->id,
                    'name' => $name,
                    'on_hand' => 0,
                    'quantity' => $quantity,
                    'message' => 'متأسفانه موجودی محصول '.$name.' به پایان رسیده است و امکان پرداخت سفارش وجود ندارد.',
                ];
            } elseif ($onHand < $quantity) {
                $issues[] = [
                    'item_id' => (int) $item->id,
                    'name' => $name,
                    'on_hand' => $onHand,
                    'quantity' => $quantity,
                    'message' => 'متأسفانه موجودی محصول '.$name.' کاهش یافته است. در حال حاضر فقط '.$onHand.' عدد از این محصول موجود است. لطفاً تعداد سفارش خود را اصلاح کنید.',
                ];
            }
        }

        return $issues;
    }

    public function commitForOrder(StoreOrder $order): bool
    {
        return DB::transaction(function () use ($order) {
            $order = StoreOrder::query()->whereKey($order->id)->lockForUpdate()->first();
            if (! $order) {
                return false;
            }

            if ($order->inventory_commit_status === StoreOrder::INVENTORY_COMMITTED) {
                return true;
            }

            $lines = $this->lockedSaleLines($order);
            foreach ($lines as $line) {
                if ($line['stock'] === null || $line['on_hand'] < $line['quantity'] || ($line['on_hand'] - $line['quantity']) < 0) {
                    return false;
                }
            }

            foreach ($lines as $line) {
                /** @var StoreInventoryStock $stock */
                $stock = $line['stock'];
                $before = (int) $stock->quantity_on_hand;
                $after = $before - $line['quantity'];
                $reserved = max(0, (int) $stock->quantity_reserved - $line['reserved_release']);

                $stock->update([
                    'quantity_on_hand' => $after,
                    'quantity_reserved' => $reserved,
                ]);

                StoreInventoryMovement::create([
                    'warehouse_id' => $stock->warehouse_id,
                    'product_id' => $line['product']->id,
                    'variation_id' => $line['variation_id'],
                    'movement_type' => 'sale',
                    'quantity_delta' => -$line['quantity'],
                    'quantity_before' => $before,
                    'quantity_after' => $after,
                    'reference_type' => StoreOrder::class,
                    'reference_id' => $order->id,
                    'reason' => 'کسر موجودی پس از پرداخت موفق فروشگاه سخت‌افزار',
                ]);

                $line['product']->update([
                    'stock_qty' => $after,
                    'stock_status' => $after > 0 ? StoreProduct::STOCK_IN : StoreProduct::STOCK_OUT,
                    'sales_count' => $line['product']->sales_count + $line['quantity'],
                ]);

                if ($line['reservation']) {
                    $line['reservation']->update(['status' => StoreStockReservation::STATUS_COMMITTED]);
                }
            }

            $order->update(['inventory_commit_status' => StoreOrder::INVENTORY_COMMITTED]);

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

        $ok = $this->commitForOrder($order);
        $order->refresh();
        if ($ok && $order->status === StoreOrder::STATUS_STOCK_CONFLICT && $order->canTransitionTo(StoreOrder::STATUS_PAID)) {
            $order->update(['status' => StoreOrder::STATUS_PAID]);
        }

        return $ok;
    }

    /**
     * @return list<array{stock: StoreInventoryStock, product: StoreProduct, variation_id: ?int, quantity: int, on_hand: int, reserved_release: int, reservation: ?StoreStockReservation}>
     */
    private function lockedSaleLines(StoreOrder $order): array
    {
        $order->loadMissing('items');
        $warehouse = StoreWarehouse::defaultWarehouse();
        $pending = [];

        foreach ($order->items as $item) {
            $productId = (int) ($item->product_id ?: ($item->metadata['product_id'] ?? 0));
            $variationId = $item->variation_id
                ? (int) $item->variation_id
                : (isset($item->metadata['variation_id']) ? (int) $item->metadata['variation_id'] : null);
            $product = $productId > 0 ? StoreProduct::query()->find($productId) : null;
            if (! $product || ! $product->manage_stock) {
                continue;
            }

            $stock = $this->inventory->ensureStockRow($product, $variationId, $warehouse);
            $pending[] = [
                'stock_id' => $stock->id,
                'product' => $product,
                'variation_id' => $variationId,
                'quantity' => (int) $item->quantity,
            ];
        }

        usort($pending, fn (array $a, array $b) => $a['stock_id'] <=> $b['stock_id']);

        $lines = [];
        foreach ($pending as $row) {
            $stock = StoreInventoryStock::query()->whereKey($row['stock_id'])->lockForUpdate()->first();
            if (! $stock) {
                $lines[] = [
                    'stock' => null,
                    'product' => $row['product'],
                    'variation_id' => $row['variation_id'],
                    'quantity' => $row['quantity'],
                    'on_hand' => 0,
                    'reserved_release' => 0,
                    'reservation' => null,
                ];

                continue;
            }

            $reservation = StoreStockReservation::query()
                ->where('store_order_id', $order->id)
                ->where('product_id', $row['product']->id)
                ->where('status', StoreStockReservation::STATUS_ACTIVE)
                ->when(
                    $row['variation_id'],
                    fn ($query) => $query->where('variation_id', $row['variation_id']),
                    fn ($query) => $query->whereNull('variation_id')
                )
                ->lockForUpdate()
                ->first();

            $lines[] = [
                'stock' => $stock,
                'product' => $row['product'],
                'variation_id' => $row['variation_id'],
                'quantity' => $row['quantity'],
                'on_hand' => (int) $stock->quantity_on_hand,
                'reserved_release' => $reservation ? (int) $reservation->quantity : 0,
                'reservation' => $reservation,
            ];
        }

        $grouped = [];
        foreach ($lines as $line) {
            $key = $line['stock'] ? (string) $line['stock']->id : 'missing-'.$line['product']->id;
            if (! isset($grouped[$key])) {
                $grouped[$key] = $line;

                continue;
            }

            $grouped[$key]['quantity'] += $line['quantity'];
            $grouped[$key]['reserved_release'] += $line['reserved_release'];
        }

        return array_values($grouped);
    }
}
