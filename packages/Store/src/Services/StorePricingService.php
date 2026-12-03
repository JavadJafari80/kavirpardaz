<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreProductVariation;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class StorePricingService
{
    public function validateSaleFields(array $data): void
    {
        $regular = (float) ($data['regular_price'] ?? 0);
        $sale = array_key_exists('sale_price', $data) && $data['sale_price'] !== null && $data['sale_price'] !== ''
            ? (float) $data['sale_price']
            : null;

        if ($sale !== null) {
            if ($sale >= $regular) {
                throw ValidationException::withMessages([
                    'sale_price' => 'قیمت فروش ویژه باید کمتر از قیمت عادی باشد.',
                ]);
            }

            $starts = ! empty($data['sale_starts_at']) ? Carbon::parse($data['sale_starts_at']) : null;
            $ends = ! empty($data['sale_ends_at']) ? Carbon::parse($data['sale_ends_at']) : null;

            if ($starts && $ends && $ends->lte($starts)) {
                throw ValidationException::withMessages([
                    'sale_ends_at' => 'تاریخ پایان فروش ویژه باید بعد از تاریخ شروع باشد.',
                ]);
            }
        }
    }

    public function unitPriceFor(StoreProduct $product, ?StoreProductVariation $variation = null, ?Carbon $at = null): string
    {
        $base = $product->effectiveUnitPrice($at);

        if ($variation) {
            return $variation->effectiveUnitPrice($base);
        }

        return $base;
    }

    /**
     * @param  iterable<\Packages\Store\Models\StoreCartItem>  $items
     * @return array{lines: array<int, array>, subtotal: string}
     */
    public function calculateCartLines(iterable $items, ?Carbon $at = null): array
    {
        $lines = [];
        $subtotal = '0.00';

        foreach ($items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }

            $unit = $this->unitPriceFor($product, $item->variation, $at);
            $lineTotal = bcmul($unit, (string) $item->quantity, 2);
            $subtotal = bcadd($subtotal, $lineTotal, 2);

            $lines[] = [
                'cart_item_id' => $item->id,
                'product_id' => $product->id,
                'variation_id' => $item->variation_id,
                'name' => $product->name.($item->variation?->label ? ' — '.$item->variation->label : ''),
                'sku' => $item->variation?->sku ?: $product->sku,
                'quantity' => (int) $item->quantity,
                'unit_price' => $unit,
                'line_total' => $lineTotal,
                'regular_price' => (string) $product->regular_price,
                'sale_active' => $product->saleIsActive($at),
            ];
        }

        return ['lines' => $lines, 'subtotal' => $subtotal];
    }
}
