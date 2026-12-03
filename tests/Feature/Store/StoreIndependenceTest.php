<?php

namespace Tests\Feature\Store;

use Packages\Catalog\Models\Product;
use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreShippingMethod;
use App\Services\Payment\Gateways\SandboxGateway;
use Packages\Store\Services\StoreCartService;
use Packages\Store\Services\StoreCheckoutService;
use Packages\Store\Services\StoreInventoryService;
use Packages\Store\Services\StorePaymentService;
use Packages\Store\Services\StoreProductService;
use Packages\Store\Services\StoreStockReservationService;
use Illuminate\Http\Request;

class StoreIndependenceTest extends StoreTestCase
{
    private function makeProduct(array $overrides = []): StoreProduct
    {
        return $this->makePublishedProduct($overrides);
    }

    public function test_creating_store_product_does_not_touch_software_products(): void
    {
        $admin = $this->storeAdmin();
        $before = Product::count();

        app(StoreProductService::class)->save(null, [
            'name' => 'هارد SSD',
            'slug' => 'ssd-1',
            'sku' => 'SSD-1',
            'regular_price' => 1000,
            'manage_stock' => true,
            'stock_qty' => 3,
            'publish_status' => StoreProduct::PUBLISH_PUBLISHED,
            'show_in_shop' => true,
            'category_ids' => [],
        ], $admin);

        $this->assertSame($before, Product::count());
        $this->assertDatabaseHas('store_products', ['slug' => 'ssd-1']);
        $this->assertDatabaseMissing('products', ['slug' => 'ssd-1']);
    }

    public function test_store_order_and_payment_use_dedicated_tables(): void
    {
        $product = $this->makeProduct(['stock_qty' => 5]);
        app(StoreInventoryService::class)->syncProductQty($product, 5, null, 'seed');
        StoreShippingMethod::create([
            'name' => 'پست', 'code' => 'post', 'type' => 'post',
            'base_price' => 20000, 'price_per_kg' => 0, 'is_active' => true,
        ]);

        $request = Request::create('/shop/cart', 'GET');
        $request->setLaravelSession($this->app['session']->driver());
        $carts = app(StoreCartService::class);
        $cart = $carts->resolveCart($request);
        $carts->addItem($cart, $product->id, 1);

        $order = app(StoreCheckoutService::class)->createOrderFromCart(
            $cart->fresh('items'),
            ['name' => 'خریدار تست', 'mobile' => '09121234567'],
            ['province' => 'تهران', 'city' => 'تهران', 'postal_code' => '1234567890', 'address_line' => 'آدرس', 'full_name' => 'خریدار', 'mobile' => '09121234567'],
            StoreShippingMethod::first()->id,
            null,
            null
        );

        $this->assertInstanceOf(StoreOrder::class, $order);
        $this->assertStringStartsWith('ST-', $order->order_number);
        $this->assertDatabaseHas('store_orders', ['id' => $order->id]);
        $this->assertDatabaseHas('store_order_items', ['store_order_id' => $order->id]);
        $this->assertDatabaseMissing('orders', ['order_number' => $order->order_number]);

        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));
        $this->assertDatabaseHas('store_payments', ['id' => $payment->id]);
        $this->assertDatabaseMissing('payments', ['transaction_reference' => $payment->transaction_reference]);

        $gateway = app(SandboxGateway::class);
        $payload = [
            'reference' => $payment->transaction_reference,
            'result' => 'success',
            'signature' => $gateway->sign($payment->transaction_reference, 'success'),
        ];
        $result = $gateway->verifyPayment($payment, $payload);
        $this->assertTrue($result->success);
        app(StorePaymentService::class)->confirmPayment($payment, null, $result->gatewayTransactionId, $result->raw);

        $order->refresh();
        $this->assertSame(StoreOrder::PAYMENT_PAID, $order->payment_status);
        $this->assertSame('committed', $order->inventory_commit_status);
    }

    public function test_software_price_change_does_not_affect_store_product(): void
    {
        $store = $this->makeProduct(['regular_price' => 111]);
        $software = Product::create([
            'name' => 'سپیدار',
            'slug' => 'sepidar-x',
            'type' => Product::TYPE_SOFTWARE,
            'base_price' => 999,
            'is_active' => true,
        ]);

        $software->update(['base_price' => 1]);
        $this->assertSame('111.00', (string) $store->fresh()->regular_price);
    }

    public function test_store_pages_render(): void
    {
        $this->makeProduct(['name' => 'کالای تست', 'slug' => 'goods-test']);
        $this->get(route('shop.index'))->assertOk();
        $this->get(route('shop.product', 'goods-test'))->assertOk();
        $this->actingAs($this->storeAdmin())->get(route('store.dashboard'))->assertOk();
        $this->actingAs($this->storeAdmin())->get(route('store.products'))->assertOk();
    }
}
