<?php

namespace Tests\Feature\Store;

use Packages\Store\Models\StoreInventoryStock;
use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StoreShippingMethod;
use Packages\Store\Models\StoreStockReservation;
use Packages\Store\Models\StoreWarehouse;
use App\Services\Payment\Gateways\SandboxGateway;
use Packages\Store\Services\StoreCartService;
use Packages\Store\Services\StoreCheckoutService;
use Packages\Store\Services\StoreInventoryService;
use Packages\Store\Services\StorePaymentService;
use Packages\Store\Services\StoreStockReservationService;
use Illuminate\Http\Request;

class StoreCheckoutInventoryTest extends StoreTestCase
{
    public function test_checkout_reserves_and_paid_order_commits_stock(): void
    {
        $product = $this->makePublishedProduct(['stock_qty' => 8]);
        $warehouse = StoreWarehouse::defaultWarehouse();
        app(StoreInventoryService::class)->syncProductQty($product, 8, null, 'seed');

        StoreShippingMethod::create([
            'name' => 'پست',
            'code' => 'post',
            'type' => 'post',
            'base_price' => 50000,
            'price_per_kg' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $request = Request::create('/shop/cart', 'GET');
        $request->setLaravelSession($this->app['session']->driver());

        $carts = app(StoreCartService::class);
        $cart = $carts->resolveCart($request);
        $carts->addItem($cart, $product->id, 2);

        $order = app(StoreCheckoutService::class)->createOrderFromCart(
            $cart->fresh('items'),
            ['name' => 'خریدار تست', 'mobile' => '09121234567'],
            [
                'province' => 'تهران',
                'city' => 'تهران',
                'postal_code' => '1234567890',
                'address_line' => 'خیابان تست',
                'full_name' => 'خریدار تست',
                'mobile' => '09121234567',
            ],
            StoreShippingMethod::first()->id,
            null,
            null
        );

        $this->assertInstanceOf(StoreOrder::class, $order);
        $this->assertStringStartsWith('ST-', $order->order_number);
        $this->assertDatabaseHas('store_stock_reservations', [
            'store_order_id' => $order->id,
            'product_id' => $product->id,
            'status' => StoreStockReservation::STATUS_ACTIVE,
            'quantity' => 2,
        ]);
        $this->assertDatabaseMissing('orders', ['order_number' => $order->order_number]);

        $stock = StoreInventoryStock::where('product_id', $product->id)->where('warehouse_id', $warehouse->id)->first();
        $this->assertSame(2, (int) $stock->quantity_reserved);
        $this->assertSame(8, (int) $stock->quantity_on_hand);

        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));
        $gateway = app(SandboxGateway::class);
        $result = $gateway->verifyPayment($payment, [
            'reference' => $payment->transaction_reference,
            'result' => 'success',
            'signature' => $gateway->sign($payment->transaction_reference, 'success'),
        ]);
        $this->assertTrue($result->success);
        app(StorePaymentService::class)->confirmPayment($payment, null, $result->gatewayTransactionId, $result->raw);

        $order->refresh();
        $this->assertSame(StoreOrder::PAYMENT_PAID, $order->payment_status);
        $this->assertSame('committed', $order->inventory_commit_status);

        $stock->refresh();
        $this->assertSame(6, (int) $stock->quantity_on_hand);
        $this->assertSame(0, (int) $stock->quantity_reserved);
        $this->assertSame(
            StoreStockReservation::STATUS_COMMITTED,
            StoreStockReservation::where('store_order_id', $order->id)->value('status')
        );
    }

    public function test_expired_reservations_are_released(): void
    {
        $product = $this->makePublishedProduct(['stock_qty' => 5]);
        app(StoreInventoryService::class)->syncProductQty($product, 5, null, 'seed');

        $request = Request::create('/shop', 'GET');
        $request->setLaravelSession($this->app['session']->driver());

        StoreShippingMethod::create([
            'name' => 'پیک',
            'code' => 'courier',
            'type' => 'courier',
            'base_price' => 0,
            'price_per_kg' => 0,
            'is_active' => true,
        ]);

        $carts = app(StoreCartService::class);
        $cart = $carts->resolveCart($request);
        $carts->addItem($cart, $product->id, 1);

        $order = app(StoreCheckoutService::class)->createOrderFromCart(
            $cart->fresh('items'),
            ['name' => 'خریدار', 'mobile' => '09120000000'],
            [
                'province' => 'تهران',
                'city' => 'تهران',
                'postal_code' => '1111111111',
                'address_line' => 'آدرس',
                'full_name' => 'خریدار',
                'mobile' => '09120000000',
            ],
            StoreShippingMethod::first()->id
        );

        StoreStockReservation::where('store_order_id', $order->id)->update([
            'expires_at' => now()->subMinute(),
        ]);

        $count = app(StoreStockReservationService::class)->expireReservations();
        $this->assertGreaterThanOrEqual(1, $count);
        $this->assertSame(
            StoreStockReservation::STATUS_EXPIRED,
            StoreStockReservation::where('store_order_id', $order->id)->value('status')
        );
    }
}
