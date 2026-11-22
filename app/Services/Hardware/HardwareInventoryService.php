<?php

namespace App\Services\Hardware;

use App\Models\Hardware\HwInventoryMovement;
use App\Models\Hardware\HwInventoryStock;
use App\Models\Hardware\HwProduct;
use App\Models\Hardware\HwWarehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HardwareInventoryService
{
    public function ensureStockRow(HwProduct $product, ?int $variationId = null, ?HwWarehouse $warehouse = null): HwInventoryStock
    {
        $warehouse ??= HwWarehouse::defaultWarehouse();

        return HwInventoryStock::firstOrCreate(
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

    public function syncProductQty(HwProduct $product, int $qty, ?int $userId = null, string $reason = 'adjustment'): HwInventoryStock
    {
        return DB::transaction(function () use ($product, $qty, $userId, $reason) {
            $stock = $this->ensureStockRow($product);
            $stock = HwInventoryStock::query()->whereKey($stock->id)->lockForUpdate()->first();

            $before = (int) $stock->quantity_on_hand;
            $delta = $qty - $before;
            $stock->update(['quantity_on_hand' => max(0, $qty)]);

            $product->update([
                'stock_qty' => max(0, $qty),
                'stock_status' => $qty > 0 ? HwProduct::STOCK_IN : ($product->allow_backorder ? HwProduct::STOCK_BACKORDER : HwProduct::STOCK_OUT),
            ]);

            if ($delta !== 0) {
                HwInventoryMovement::create([
                    'warehouse_id' => $stock->warehouse_id,
                    'product_id' => $product->id,
                    'variation_id' => $stock->variation_id,
                    'movement_type' => 'adjustment',
                    'quantity_delta' => $delta,
                    'quantity_after' => (int) $stock->quantity_on_hand,
                    'reason' => $reason,
                    'user_id' => $userId,
                ]);
            }

            return $stock->fresh();
        });
    }

    public function receive(HwProduct $product, int $qty, ?int $userId = null, string $reason = 'receipt'): HwInventoryStock
    {
        if ($qty <= 0) {
            throw ValidationException::withMessages(['qty' => 'تعداد ورود باید بزرگ‌تر از صفر باشد.']);
        }

        return DB::transaction(function () use ($product, $qty, $userId, $reason) {
            $stock = $this->ensureStockRow($product);
            $stock = HwInventoryStock::query()->whereKey($stock->id)->lockForUpdate()->first();
            $stock->update(['quantity_on_hand' => $stock->quantity_on_hand + $qty]);
            $product->update([
                'stock_qty' => $stock->quantity_on_hand,
                'stock_status' => HwProduct::STOCK_IN,
            ]);

            HwInventoryMovement::create([
                'warehouse_id' => $stock->warehouse_id,
                'product_id' => $product->id,
                'movement_type' => 'receipt',
                'quantity_delta' => $qty,
                'quantity_after' => $stock->quantity_on_hand,
                'reason' => $reason,
                'user_id' => $userId,
            ]);

            return $stock->fresh();
        });
    }

    public function assertSellable(HwProduct $product, int $qty, ?int $variationId = null): void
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
