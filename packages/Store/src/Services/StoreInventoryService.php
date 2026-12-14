<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreInventoryMovement;
use Packages\Store\Models\StoreInventoryStock;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreWarehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreInventoryService
{
    public function ensureStockRow(StoreProduct $product, ?int $variationId = null, ?StoreWarehouse $warehouse = null): StoreInventoryStock
    {
        $warehouse ??= StoreWarehouse::defaultWarehouse();

        return StoreInventoryStock::firstOrCreate(
            [
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'variation_id' => $variationId,
            ],
            [
                'quantity_on_hand' => (int) $product->stock_qty,
                'quantity_reserved' => 0,
            ]
        );
    }

    public function syncProductQty(StoreProduct $product, int $qty, ?int $userId = null, string $reason = 'adjustment'): StoreInventoryStock
    {
        return DB::transaction(function () use ($product, $qty, $userId, $reason) {
            $stock = $this->ensureStockRow($product);
            $stock = StoreInventoryStock::query()->whereKey($stock->id)->lockForUpdate()->first();

            $before = (int) $stock->quantity_on_hand;
            $delta = $qty - $before;
            $next = max(0, $qty);
            $stock->update(['quantity_on_hand' => $next]);

            $product->update([
                'stock_qty' => max(0, $qty),
                'stock_status' => $qty > 0 ? StoreProduct::STOCK_IN : ($product->allow_backorder ? StoreProduct::STOCK_BACKORDER : StoreProduct::STOCK_OUT),
            ]);

            if ($delta !== 0) {
                StoreInventoryMovement::create([
                    'warehouse_id' => $stock->warehouse_id,
                    'product_id' => $product->id,
                    'variation_id' => $stock->variation_id,
                    'movement_type' => 'adjustment',
                    'quantity_delta' => $delta,
                    'quantity_before' => $before,
                    'quantity_after' => (int) $stock->quantity_on_hand,
                    'reason' => $reason,
                    'user_id' => $userId,
                ]);
            }

            return $stock->fresh();
        });
    }

    public function receive(StoreProduct $product, int $qty, ?int $userId = null, string $reason = 'receipt'): StoreInventoryStock
    {
        if ($qty <= 0) {
            throw ValidationException::withMessages(['qty' => 'تعداد ورود باید بزرگ‌تر از صفر باشد.']);
        }

        return DB::transaction(function () use ($product, $qty, $userId, $reason) {
            $stock = $this->ensureStockRow($product);
            $stock = StoreInventoryStock::query()->whereKey($stock->id)->lockForUpdate()->first();
            $before = (int) $stock->quantity_on_hand;
            $stock->update(['quantity_on_hand' => $before + $qty]);
            $product->update([
                'stock_qty' => $stock->quantity_on_hand,
                'stock_status' => StoreProduct::STOCK_IN,
            ]);

            StoreInventoryMovement::create([
                'warehouse_id' => $stock->warehouse_id,
                'product_id' => $product->id,
                'movement_type' => 'receipt',
                'quantity_delta' => $qty,
                'quantity_before' => $before,
                'quantity_after' => $stock->quantity_on_hand,
                'reason' => $reason,
                'user_id' => $userId,
            ]);

            return $stock->fresh();
        });
    }

    public function assertSellable(StoreProduct $product, int $qty, ?int $variationId = null): void
    {
        if (! $product->isPurchasable()) {
            throw ValidationException::withMessages(['product' => 'این محصول قابل خرید نیست.']);
        }

        if (! $product->manage_stock) {
            return;
        }

        $stock = $this->ensureStockRow($product, $variationId);
        if ($stock->sellable() < $qty) {
            if (! $product->allow_backorder) {
                throw ValidationException::withMessages([
                    'quantity' => 'موجودی کافی نیست. موجود قابل فروش: '.$stock->sellable(),
                ]);
            }
        }
    }
}
