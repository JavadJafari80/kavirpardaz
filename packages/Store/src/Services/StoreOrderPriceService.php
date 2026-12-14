<?php

namespace Packages\Store\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StoreOrderItem;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreWarehouse;

class StoreOrderPriceService
{
    public const PRICE_CHANGED_MESSAGE = 'قیمت برخی از محصولات سفارش شما تغییر کرده است. مبلغ سفارش بر اساس قیمت‌های جدید به‌روزرسانی شده است. آیا همچنان مایل به ادامه پرداخت هستید؟';

    public function __construct(
        private StorePricingService $pricing,
        private StoreCouponService $coupons,
        private StoreShippingService $shipping,
        private StoreInventoryService $inventory,
    ) {}

    /**
     * Current server-side prices for an existing order. Nothing is written.
     *
     * @return array{
     *     lines: list<array{item: StoreOrderItem, unit: string, line_total: string, name: string, sku: ?string, product_id: ?int, variation_id: ?int, quantity: int}>,
     *     product_changes: list<array{item_id: int, name: string, old_unit: string, new_unit: string, quantity: int, delta: string}>,
     *     subtotal: string,
     *     discount: string,
     *     shipping: string,
     *     tax: string,
     *     total: string,
     *     needs_update: bool
     * }
     */
    public function quote(StoreOrder $order): array
    {
        $order->loadMissing(['items.product', 'items.variation', 'shipments']);

        $lines = [];
        $changes = [];
        $subtotal = '0.00';

        foreach ($order->items as $item) {
            $unit = $this->currentUnit($item);
            $stored = $this->money($item->unit_price);
            $quantity = (int) $item->quantity;
            $lineTotal = bcmul($unit, (string) $quantity, 2);
            $subtotal = bcadd($subtotal, $lineTotal, 2);

            if (bccomp($unit, $stored, 2) !== 0) {
                $changes[] = [
                    'item_id' => (int) $item->id,
                    'name' => (string) ($item->product_name_snapshot ?: 'محصول'),
                    'old_unit' => $stored,
                    'new_unit' => $unit,
                    'quantity' => $quantity,
                    'delta' => bcsub($unit, $stored, 2),
                ];
            }

            $lines[] = [
                'item' => $item,
                'unit' => $unit,
                'line_total' => $lineTotal,
                'name' => (string) $item->product_name_snapshot,
                'sku' => $item->sku_snapshot,
                'product_id' => $item->product_id ? (int) $item->product_id : null,
                'variation_id' => $item->variation_id ? (int) $item->variation_id : null,
                'quantity' => $quantity,
            ];
        }

        $discount = $this->discountFor($order->coupon_code, $subtotal);
        $methodId = $order->shipments->first()?->shipping_method_id;
        $shippingAmount = $this->shipping->quote($methodId ? (int) $methodId : null, $subtotal);
        $tax = '0.00';
        $total = bcadd(bcsub($subtotal, $discount, 2), bcadd($shippingAmount, $tax, 2), 2);
        if (bccomp($total, '0', 2) < 0) {
            $total = '0.00';
        }

        $needsUpdate = $changes !== []
            || bccomp($this->money($order->subtotal), $subtotal, 2) !== 0
            || bccomp($this->money($order->discount_amount), $discount, 2) !== 0
            || bccomp($this->money($order->shipping_amount), $shippingAmount, 2) !== 0
            || bccomp($this->money($order->tax_amount), $tax, 2) !== 0
            || bccomp($this->money($order->total_amount), $total, 2) !== 0;

        return [
            'lines' => $lines,
            'product_changes' => $changes,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shippingAmount,
            'tax' => $tax,
            'total' => $total,
            'needs_update' => $needsUpdate,
        ];
    }

    /**
     * Saves the quoted prices. When acknowledgement is required, the next
     * payment attempt must present the stored token for this order.
     */
    public function persist(StoreOrder $order, array $quote, bool $requireAcknowledgement): void
    {
        $previousTotal = $this->money($order->total_amount);
        $snapshot = $order->snapshot ?? [];
        $snapshotLines = [];

        foreach ($quote['lines'] as $line) {
            /** @var StoreOrderItem $item */
            $item = $line['item'];
            $item->update([
                'unit_price' => $line['unit'],
                'line_total' => $line['line_total'],
            ]);
            $snapshotLines[] = [
                'product_id' => $line['product_id'],
                'variation_id' => $line['variation_id'],
                'name' => $line['name'],
                'sku' => $line['sku'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit'],
                'line_total' => $line['line_total'],
            ];
        }

        $shipment = $order->shipments->first();
        if ($shipment) {
            $shipment->update(['shipping_amount' => $quote['shipping']]);
        }

        if ($requireAcknowledgement) {
            $snapshot['price_review'] = [
                'pending' => true,
                'token' => Str::random(40),
                'changes' => $quote['product_changes'],
                'previous_total' => $previousTotal,
                'new_total' => $quote['total'],
                'at' => now()->toIso8601String(),
            ];
        } else {
            $review = is_array($snapshot['price_review'] ?? null) ? $snapshot['price_review'] : [];
            $review['pending'] = false;
            unset($review['token']);
            $snapshot['price_review'] = $review;
        }

        $snapshot['lines'] = $snapshotLines;
        $snapshot['totals'] = [
            'subtotal' => $quote['subtotal'],
            'discount' => $quote['discount'],
            'shipping' => $quote['shipping'],
            'tax' => $quote['tax'],
            'total' => $quote['total'],
        ];

        $order->update([
            'subtotal' => $quote['subtotal'],
            'discount_amount' => $quote['discount'],
            'tax_amount' => $quote['tax'],
            'shipping_amount' => $quote['shipping'],
            'total_amount' => $quote['total'],
            'snapshot' => $snapshot,
        ]);
    }

    public function acceptReview(StoreOrder $order): void
    {
        $snapshot = $order->snapshot ?? [];
        $review = is_array($snapshot['price_review'] ?? null) ? $snapshot['price_review'] : [];
        $review['pending'] = false;
        $review['accepted_at'] = now()->toIso8601String();
        unset($review['token']);
        $snapshot['price_review'] = $review;
        $order->update(['snapshot' => $snapshot]);
    }

    public function updateQuantity(StoreOrder $order, int $itemId, int $quantity, StoreStockReservationService $reservations): void
    {
        if ($quantity < 1 || $quantity > 99) {
            throw ValidationException::withMessages([
                'quantity' => 'تعداد واردشده معتبر نیست.',
            ]);
        }

        DB::transaction(function () use ($order, $itemId, $quantity, $reservations): void {
            /** @var StoreOrder $locked */
            $locked = StoreOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isPayable()) {
                throw ValidationException::withMessages([
                    'quantity' => 'این سفارش قابل اصلاح نیست.',
                ]);
            }

            $item = $locked->items()->whereKey($itemId)->first();
            if (! $item) {
                throw ValidationException::withMessages([
                    'quantity' => 'قلم سفارش یافت نشد.',
                ]);
            }

            $this->assertQuantityAvailable($item, $quantity);
            $item->update([
                'quantity' => $quantity,
                'line_total' => bcmul($this->money($item->unit_price), (string) $quantity, 2),
            ]);

            $locked->unsetRelation('items');
            $locked->unsetRelation('shipments');
            $quote = $this->quote($locked->fresh(['items.product', 'items.variation', 'shipments']));
            $this->persist($locked, $quote, $quote['product_changes'] !== []);

            $fresh = $locked->fresh('items');
            $reservations->releaseActiveForOrder($fresh);
            $reservations->reserveForOrder($fresh);
        });
    }

    public function removeItem(StoreOrder $order, int $itemId, StoreStockReservationService $reservations): void
    {
        DB::transaction(function () use ($order, $itemId, $reservations): void {
            /** @var StoreOrder $locked */
            $locked = StoreOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isPayable()) {
                throw ValidationException::withMessages([
                    'quantity' => 'این سفارش قابل اصلاح نیست.',
                ]);
            }

            if ($locked->items()->count() < 2) {
                throw ValidationException::withMessages([
                    'quantity' => 'تنها قلم سفارش حذف نمی‌شود. سفارش حفظ شده است و می‌توانید از فروشگاه خرید دیگری ثبت کنید.',
                ]);
            }

            $item = $locked->items()->whereKey($itemId)->first();
            if (! $item) {
                throw ValidationException::withMessages(['quantity' => 'قلم سفارش یافت نشد.']);
            }

            $item->delete();
            $locked->unsetRelation('items');
            $locked->unsetRelation('shipments');
            $quote = $this->quote($locked->fresh(['items.product', 'items.variation', 'shipments']));
            $this->persist($locked, $quote, $quote['product_changes'] !== []);

            $fresh = $locked->fresh('items');
            $reservations->releaseActiveForOrder($fresh);
            $reservations->reserveForOrder($fresh);
        });
    }

    private function assertQuantityAvailable(StoreOrderItem $item, int $quantity): void
    {
        $productId = (int) ($item->product_id ?: ($item->metadata['product_id'] ?? 0));
        $product = $productId > 0 ? StoreProduct::query()->find($productId) : null;
        if (! $product || ! $product->manage_stock) {
            return;
        }

        $variationId = $item->variation_id
            ? (int) $item->variation_id
            : (isset($item->metadata['variation_id']) ? (int) $item->metadata['variation_id'] : null);
        $stock = $this->inventory->ensureStockRow($product, $variationId, StoreWarehouse::defaultWarehouse());
        $onHand = (int) $stock->quantity_on_hand;
        $name = (string) ($item->product_name_snapshot ?: $product->name);

        if ($onHand <= 0) {
            throw ValidationException::withMessages([
                'stock' => 'متأسفانه موجودی محصول '.$name.' به پایان رسیده است و امکان پرداخت سفارش وجود ندارد.',
            ]);
        }

        if ($onHand < $quantity) {
            throw ValidationException::withMessages([
                'stock' => 'متأسفانه موجودی محصول '.$name.' کاهش یافته است. در حال حاضر فقط '.$onHand.' عدد از این محصول موجود است. لطفاً تعداد سفارش خود را اصلاح کنید.',
            ]);
        }
    }

    private function currentUnit(StoreOrderItem $item): string
    {
        $product = $item->product;
        if (! $product) {
            return $this->money($item->unit_price);
        }

        return $this->money($this->pricing->unitPriceFor($product, $item->variation));
    }

    private function discountFor(?string $code, string $subtotal): string
    {
        try {
            return $this->money($this->coupons->resolve($code, $subtotal)['discount']);
        } catch (ValidationException) {
            return '0.00';
        }
    }

    private function money(mixed $value): string
    {
        return bcadd((string) ($value ?? '0'), '0', 2);
    }
}
