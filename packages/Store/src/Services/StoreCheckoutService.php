<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreCart;
use Packages\Store\Models\StoreCustomer;
use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StoreOrderItem;
use Packages\Store\Models\StoreOrderShipment;
use Packages\Store\Models\StoreOrderStatusHistory;
use App\Models\User;
use Packages\Sales\Services\CheckoutService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreCheckoutService
{
    public function __construct(
        private StoreCartService $carts,
        private StorePricingService $pricing,
        private StoreShippingService $shipping,
        private StoreCouponService $coupons,
        private StoreStockReservationService $reservations,
        private CheckoutService $checkoutHelper,
    ) {}

    public function createOrderFromCart(
        StoreCart $cart,
        array $buyer,
        array $address,
        ?int $shippingMethodId = null,
        ?string $couponCode = null,
        ?User $user = null,
    ): StoreOrder {
        $cart->load(['items.product', 'items.variation']);
        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'سبد خرید خالی است.']);
        }

        $name = trim((string) ($buyer['name'] ?? ''));
        $mobile = $this->checkoutHelper->normalizeMobile((string) ($buyer['mobile'] ?? ''));
        if (mb_strlen($name) < 3) {
            throw ValidationException::withMessages(['name' => 'نام خریدار را کامل وارد کنید.']);
        }
        if (! $mobile) {
            throw ValidationException::withMessages(['mobile' => 'موبایل معتبر نیست.']);
        }

        $calc = $this->pricing->calculateCartLines($cart->items);
        $couponResult = $this->coupons->resolve($couponCode, $calc['subtotal']);
        $discount = $couponResult['discount'];
        $shippingAmount = $this->shipping->quote($shippingMethodId, $calc['subtotal']);
        $tax = '0.00';
        $total = bcadd(bcsub($calc['subtotal'], $discount, 2), $shippingAmount, 2);
        if (bccomp($total, '0', 2) < 0) {
            $total = '0.00';
        }

        return DB::transaction(function () use ($cart, $name, $mobile, $buyer, $address, $shippingMethodId, $calc, $discount, $shippingAmount, $tax, $total, $couponResult, $user) {
            $customer = StoreCustomer::withTrashed()->firstOrCreate(
                ['mobile' => $mobile],
                [
                    'full_name' => $name,
                    'user_id' => $user?->id,
                    'company' => $buyer['company'] ?? null,
                    'national_id' => $buyer['national_id'] ?? null,
                ]
            );
            if ($customer->trashed()) {
                $customer->restore();
            }
            $customer->update([
                'full_name' => $name,
                'user_id' => $customer->user_id ?: $user?->id,
            ]);

            $order = StoreOrder::create([
                'order_number' => $this->nextOrderNumber(),
                'tracking_code' => strtoupper(Str::random(12)),
                'store_customer_id' => $customer->id,
                'user_id' => $user?->id,
                'status' => StoreOrder::STATUS_PENDING_PAYMENT,
                'payment_status' => StoreOrder::PAYMENT_UNPAID,
                'fulfillment_status' => StoreOrder::FULFILLMENT_PENDING,
                'inventory_commit_status' => 'pending',
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'shipping_amount' => $shippingAmount,
                'total_amount' => $total,
                'paid_amount' => 0,
                'buyer_name' => $name,
                'buyer_mobile' => $mobile,
                'buyer_company' => $buyer['company'] ?? null,
                'buyer_national_id' => $buyer['national_id'] ?? null,
                'coupon_code' => $couponResult['coupon']?->code,
                'snapshot' => [
                    'schema_version' => 1,
                    'domain' => 'store',
                    'currency' => config('store.currency_label', 'تومان'),
                    'lines' => $calc['lines'],
                    'coupon' => $couponResult['coupon']?->code,
                    'address' => $address,
                    'totals' => [
                        'subtotal' => $calc['subtotal'],
                        'discount' => $discount,
                        'shipping' => $shippingAmount,
                        'tax' => $tax,
                        'total' => $total,
                    ],
                ],
            ]);

            foreach ($calc['lines'] as $line) {
                StoreOrderItem::create([
                    'store_order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'variation_id' => $line['variation_id'],
                    'product_name_snapshot' => $line['name'],
                    'sku_snapshot' => $line['sku'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_amount' => 0,
                    'line_total' => $line['line_total'],
                    'metadata' => [
                        'product_id' => $line['product_id'],
                        'variation_id' => $line['variation_id'],
                    ],
                ]);
            }

            StoreOrderShipment::create([
                'store_order_id' => $order->id,
                'shipping_method_id' => $shippingMethodId,
                'status' => 'pending',
                'shipping_amount' => $shippingAmount,
                'address_snapshot' => $address,
            ]);

            StoreOrderStatusHistory::create([
                'store_order_id' => $order->id,
                'from_status' => null,
                'to_status' => StoreOrder::STATUS_PENDING_PAYMENT,
                'user_id' => $user?->id,
                'note' => 'ثبت سفارش فروشگاه سخت‌افزار',
            ]);

            $this->reservations->reserveForOrder($order);

            if ($couponResult['coupon']) {
                $this->coupons->incrementUsage($couponResult['coupon']);
            }

            $this->carts->clear($cart);

            return $order->fresh(['items', 'payments']);
        });
    }

    private function nextOrderNumber(): string
    {
        do {
            $number = 'ST-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (StoreOrder::where('order_number', $number)->exists());

        return $number;
    }
}
