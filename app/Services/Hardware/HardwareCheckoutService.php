<?php

namespace App\Services\Hardware;

use Packages\Customers\Models\Customer;
use App\Models\Hardware\HwCart;
use App\Models\Hardware\HwOrderShipment;
use App\Models\Hardware\HwOrderStatusHistory;
use Packages\Sales\Models\Order;
use Packages\Sales\Models\OrderItem;
use App\Models\User;
use Packages\Sales\Services\CheckoutService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HardwareCheckoutService
{
    public function __construct(
        private HardwareCartService $carts,
        private HardwarePricingService $pricing,
        private HardwareShippingService $shipping,
        private HardwareCouponService $coupons,
        private StockReservationService $reservations,
        private CheckoutService $checkoutHelper,
    ) {}

    public function createOrderFromCart(
        HwCart $cart,
        array $buyer,
        array $address,
        ?int $shippingMethodId = null,
        ?string $couponCode = null,
        ?User $user = null,
    ): Order {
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
            $customer = Customer::withTrashed()->firstOrCreate(
                ['mobile' => $mobile],
                [
                    'full_name' => $name,
                    'type' => Customer::TYPE_INDIVIDUAL,
                    'status' => Customer::STATUS_ACTIVE,
                ]
            );
            if ($customer->trashed()) {
                $customer->restore();
            }
            if ($customer->full_name !== $name) {
                $customer->update(['full_name' => $name]);
            }

            $order = Order::create([
                'order_number' => $this->nextOrderNumber(),
                'tracking_code' => strtoupper(Str::random(12)),
                'customer_id' => $customer->id,
                'user_id' => $user?->id,
                'source' => Order::SOURCE_HARDWARE,
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_UNPAID,
                'fulfillment_status' => Order::FULFILLMENT_PENDING,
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
                'snapshot' => [
                    'schema_version' => 1,
                    'domain' => 'hardware',
                    'currency' => 'تومان',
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
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => null,
                    'line_kind' => 'hardware_product',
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

            HwOrderShipment::create([
                'order_id' => $order->id,
                'shipping_method_id' => $shippingMethodId,
                'status' => 'pending',
                'shipping_amount' => $shippingAmount,
                'address_snapshot' => $address,
            ]);

            HwOrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => Order::STATUS_PENDING_PAYMENT,
                'user_id' => $user?->id,
                'note' => 'ثبت سفارش سخت‌افزار',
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
            $number = 'HW-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
