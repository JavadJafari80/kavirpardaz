<?php

namespace Tests\Feature\Store;

use App\Services\Payment\Gateways\SandboxGateway;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Packages\Store\Http\Livewire\Admin\OrderList;
use Packages\Store\Models\StoreInventoryMovement;
use Packages\Store\Models\StoreInventoryStock;
use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StorePayment;
use Packages\Store\Models\StoreShippingMethod;
use Packages\Store\Services\StoreCartService;
use Packages\Store\Services\StoreCheckoutService;
use Packages\Store\Services\StoreInventoryService;
use Packages\Sales\Models\Order as SoftwareOrder;
use Packages\Store\Services\StorePaymentService;
use Packages\Store\Services\StoreStockReservationService;
use Illuminate\Http\Request;
use Packages\Store\Http\Livewire\Public\PaymentPage;

class StoreOrderExpiryInventoryTest extends StoreTestCase
{
    private function placeOrder(int $stock, int $qty = 1): array
    {
        $product = $this->makePublishedProduct(['stock_qty' => $stock, 'name' => 'کالای تست انبار']);
        app(StoreInventoryService::class)->syncProductQty($product, $stock, null, 'seed');

        StoreShippingMethod::create([
            'name' => 'پست',
            'code' => 'post-'.uniqid(),
            'type' => 'post',
            'base_price' => 0,
            'price_per_kg' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $request = Request::create('/shop/cart', 'GET');
        $request->setLaravelSession($this->app['session']->driver());
        $carts = app(StoreCartService::class);
        $cart = $carts->resolveCart($request);
        $carts->addItem($cart, $product->id, $qty);

        $order = app(StoreCheckoutService::class)->createOrderFromCart(
            $cart->fresh('items'),
            ['name' => 'خریدار تست', 'mobile' => '09120000000'],
            [
                'province' => 'تهران',
                'city' => 'تهران',
                'postal_code' => '1234567890',
                'address_line' => 'خیابان تست',
                'full_name' => 'خریدار تست',
                'mobile' => '09120000000',
            ],
            StoreShippingMethod::query()->latest('id')->value('id'),
            null,
            null
        );

        return [$order, $product];
    }

    private function setOnHand(int $productId, int $qty): void
    {
        StoreInventoryStock::query()->where('product_id', $productId)->update(['quantity_on_hand' => $qty]);
    }

    private function onHand(int $productId): int
    {
        return (int) StoreInventoryStock::query()->where('product_id', $productId)->value('quantity_on_hand');
    }

    private function confirm(StoreOrder $order): StorePayment
    {
        $payment = $order->payments()->latest('id')->first()
            ?? app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));
        $gateway = app(SandboxGateway::class);
        $result = $gateway->verifyPayment($payment, [
            'reference' => $payment->transaction_reference,
            'result' => 'success',
            'signature' => $gateway->sign($payment->transaction_reference, 'success'),
        ]);
        $this->assertTrue($result->success);
        app(StorePaymentService::class)->confirmPayment($payment, null, $result->gatewayTransactionId, $result->raw);

        return $payment->fresh();
    }

    public function test_unpaid_order_older_than_twenty_four_hours_can_still_be_paid(): void
    {
        [$order] = $this->placeOrder(4);
        $order->forceFill(['created_at' => now()->subHours(30)])->save();

        $payment = app(StorePaymentService::class)->initiate($order->fresh(), app(StoreStockReservationService::class));

        $this->assertSame(StorePayment::STATUS_PENDING, $payment->status);
        $this->assertSame(StoreOrder::STATUS_PAYMENT_PROCESSING, $order->fresh()->status);
        $this->assertNotSame(StoreOrder::STATUS_EXPIRED, $order->fresh()->status);
    }

    public function test_unpaid_order_expiry_command_is_not_scheduled(): void
    {
        $commands = array_keys(Artisan::all());
        $this->assertNotContains('store:expire-unpaid-orders', $commands);

        $scheduled = collect(app(Schedule::class)->events())->contains(
            fn ($event) => str_contains((string) $event->command, 'store:expire-unpaid-orders')
        );
        $this->assertFalse($scheduled);

        $reservations = collect(app(Schedule::class)->events())->contains(
            fn ($event) => str_contains((string) $event->command, 'store:release-expired-reservations')
        );
        $this->assertTrue($reservations);

        [$order] = $this->placeOrder(4);
        $order->forceFill(['created_at' => now()->subDays(3), 'status' => StoreOrder::STATUS_EXPIRED])->save();
        $this->assertSame(StoreOrder::STATUS_EXPIRED, $order->fresh()->status);
        $this->assertSame(0, $order->fresh()->payments()->count());
    }

    public function test_zero_stock_blocks_payment_start(): void
    {
        [$order, $product] = $this->placeOrder(3);
        $this->setOnHand($product->id, 0);

        $this->followingRedirects()
            ->post(route('store.payment.initiate', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]))
            ->assertSee('موجودی محصول کالای تست انبار به پایان رسیده است');

        $this->assertSame(0, $order->fresh()->payments()->count());
        $this->assertSame(StoreOrder::PAYMENT_UNPAID, $order->fresh()->payment_status);
        $this->assertSame(0, $this->onHand($product->id));
    }

    public function test_insufficient_stock_blocks_payment_start(): void
    {
        [$order, $product] = $this->placeOrder(5, 3);
        $this->setOnHand($product->id, 1);

        $this->followingRedirects()
            ->post(route('store.payment.initiate', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]))
            ->assertSee('فقط 1 عدد از این محصول موجود است')
            ->assertSee('کالای تست انبار');

        $this->assertSame(0, $order->fresh()->payments()->count());
        $this->assertSame(1, $this->onHand($product->id));
    }

    public function test_sufficient_stock_starts_payment(): void
    {
        [$order, $product] = $this->placeOrder(4, 1);
        $before = $this->onHand($product->id);

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertRedirect();

        $this->assertSame(1, $order->fresh()->payments()->where('status', StorePayment::STATUS_PENDING)->count());
        $this->assertSame($before, $this->onHand($product->id));
    }

    public function test_successful_confirmation_deducts_stock_once(): void
    {
        [$order, $product] = $this->placeOrder(8, 2);
        app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));
        $this->assertSame(8, $this->onHand($product->id));

        $this->confirm($order);

        $order->refresh();
        $this->assertSame(StoreOrder::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(StoreOrder::STATUS_PAID, $order->status);
        $this->assertSame(StoreOrder::INVENTORY_COMMITTED, $order->inventory_commit_status);
        $this->assertSame(6, $this->onHand($product->id));

        $movement = StoreInventoryMovement::query()->where('movement_type', 'sale')->where('reference_id', $order->id)->first();
        $this->assertNotNull($movement);
        $this->assertSame(8, (int) $movement->quantity_before);
        $this->assertSame(6, (int) $movement->quantity_after);
        $this->assertSame(-2, (int) $movement->quantity_delta);
    }

    public function test_stock_never_goes_negative_and_duplicate_callback_does_not_deduct_again(): void
    {
        [$order, $product] = $this->placeOrder(1, 1);
        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));
        $gateway = app(SandboxGateway::class);
        $payload = [
            'reference' => $payment->transaction_reference,
            'result' => 'success',
            'signature' => $gateway->sign($payment->transaction_reference, 'success'),
        ];

        $this->post(route('store.payment.callback'), $payload)->assertRedirect();
        $this->post(route('store.payment.callback'), $payload)->assertRedirect();

        $this->assertSame(0, $this->onHand($product->id));
        $this->assertGreaterThanOrEqual(0, $this->onHand($product->id));
        $this->assertSame(1, StoreInventoryMovement::query()->where('movement_type', 'sale')->where('reference_id', $order->id)->count());
    }

    public function test_two_buyers_cannot_oversell_limited_stock(): void
    {
        $product = $this->makePublishedProduct(['stock_qty' => 5, 'name' => 'کالای محدود']);
        app(StoreInventoryService::class)->syncProductQty($product, 5, null, 'seed');
        StoreShippingMethod::create([
            'name' => 'پست',
            'code' => 'post-race',
            'type' => 'post',
            'base_price' => 0,
            'price_per_kg' => 0,
            'is_active' => true,
        ]);

        $orders = [];
        foreach (['09121111111', '09122222222'] as $mobile) {
            $request = Request::create('/shop/cart', 'GET');
            $request->setLaravelSession($this->app['session']->driver());
            $carts = app(StoreCartService::class);
            $cart = $carts->resolveCart($request);
            $carts->addItem($cart, $product->id, 1);
            $orders[] = app(StoreCheckoutService::class)->createOrderFromCart(
                $cart->fresh('items'),
                ['name' => 'خریدار '.$mobile, 'mobile' => $mobile],
                [
                    'province' => 'تهران',
                    'city' => 'تهران',
                    'postal_code' => '1234567890',
                    'address_line' => 'خیابان تست',
                    'full_name' => 'خریدار',
                    'mobile' => $mobile,
                ],
                StoreShippingMethod::query()->where('code', 'post-race')->value('id'),
                null,
                null
            );
        }

        $this->setOnHand($product->id, 1);
        app(StorePaymentService::class)->initiate($orders[0], app(StoreStockReservationService::class));
        app(StorePaymentService::class)->initiate($orders[1], app(StoreStockReservationService::class));
        $this->confirm($orders[0]);
        $this->confirm($orders[1]->fresh());

        $this->assertSame(0, $this->onHand($product->id));
        $this->assertGreaterThanOrEqual(0, $this->onHand($product->id));
        $paid = StoreOrder::query()->where('status', StoreOrder::STATUS_PAID)->count();
        $conflict = StoreOrder::query()->where('status', StoreOrder::STATUS_STOCK_CONFLICT)->count();
        $this->assertSame(1, $paid);
        $this->assertSame(1, $conflict);
        $this->assertSame(StoreOrder::PAYMENT_PAID, $orders[1]->fresh()->payment_status);
        $this->assertNotSame(StoreOrder::INVENTORY_COMMITTED, $orders[1]->fresh()->inventory_commit_status);
    }

    public function test_paid_but_short_stock_is_kept_for_review_without_deduction(): void
    {
        [$order, $product] = $this->placeOrder(4, 2);
        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));
        $this->setOnHand($product->id, 0);

        $gateway = app(SandboxGateway::class);
        $result = $gateway->verifyPayment($payment, [
            'reference' => $payment->transaction_reference,
            'result' => 'success',
            'signature' => $gateway->sign($payment->transaction_reference, 'success'),
        ]);
        app(StorePaymentService::class)->confirmPayment($payment, null, $result->gatewayTransactionId, $result->raw);

        $order->refresh();
        $payment->refresh();
        $this->assertSame(StorePayment::STATUS_SUCCESS, $payment->status);
        $this->assertSame(StoreOrder::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(StoreOrder::STATUS_STOCK_CONFLICT, $order->status);
        $this->assertSame(StoreOrder::INVENTORY_SHORTAGE, $order->inventory_commit_status);
        $this->assertSame(0, $this->onHand($product->id));
        $this->assertNotSame(StoreOrder::STATUS_PAID, $order->status);
        $this->assertNotEmpty($order->fulfillmentIssues());
    }

    public function test_old_unpaid_order_can_still_be_confirmed_and_paid_order_stays_paid(): void
    {
        [$order, $product] = $this->placeOrder(3, 1);
        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));
        $order->forceFill(['created_at' => now()->subHours(26)])->save();

        $gateway = app(SandboxGateway::class);
        $result = $gateway->verifyPayment($payment, [
            'reference' => $payment->transaction_reference,
            'result' => 'success',
            'signature' => $gateway->sign($payment->transaction_reference, 'success'),
        ]);
        app(StorePaymentService::class)->confirmPayment($payment->fresh(), null, $result->gatewayTransactionId, $result->raw);

        $order->refresh();
        $this->assertSame(StorePayment::STATUS_SUCCESS, $payment->fresh()->status);
        $this->assertSame(StoreOrder::STATUS_PAID, $order->status);
        $this->assertSame(StoreOrder::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(StoreOrder::INVENTORY_COMMITTED, $order->inventory_commit_status);
        $this->assertSame(2, $this->onHand($product->id));

        [$paidOrder, $paidProduct] = $this->placeOrder(2, 1);
        app(StorePaymentService::class)->initiate($paidOrder, app(StoreStockReservationService::class));
        $this->confirm($paidOrder);
        $left = $this->onHand($paidProduct->id);
        $paidOrder->fresh()->forceFill(['created_at' => now()->subDays(3)])->save();
        $this->assertSame(StoreOrder::STATUS_PAID, $paidOrder->fresh()->status);
        $this->assertSame($left, $this->onHand($paidProduct->id));
    }

    public function test_invalid_callback_does_not_change_stock_or_payment(): void
    {
        [$order, $product] = $this->placeOrder(6, 1);
        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));
        $before = $this->onHand($product->id);

        $this->post(route('store.payment.callback'), [
            'reference' => $payment->transaction_reference,
            'result' => 'success',
            'signature' => 'forged-signature',
        ])->assertRedirect();

        $this->assertSame(StorePayment::STATUS_FAILED, $payment->fresh()->status);
        $this->assertNotSame(StoreOrder::PAYMENT_PAID, $order->fresh()->payment_status);
        $this->assertSame($before, $this->onHand($product->id));
        $this->assertSame(0, StoreInventoryMovement::query()->where('movement_type', 'sale')->where('reference_id', $order->id)->count());
    }

    public function test_payment_page_keeps_pay_button_for_old_unpaid_orders(): void
    {
        [$order] = $this->placeOrder(2, 1);
        $order->forceFill(['created_at' => now()->subHours(30)])->save();

        $this->get(route('shop.payment.show', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertOk()
            ->assertDontSee('زمان باقی‌مانده تا پایان مهلت پرداخت')
            ->assertDontSee('مهلت پرداخت این سفارش به پایان رسیده')
            ->assertSee('پرداخت آنلاین');
    }

    public function test_price_change_updates_order_shows_warning_and_does_not_open_gateway(): void
    {
        [$order, $product] = $this->placeOrder(4, 2);
        $product->update(['regular_price' => 700000]);
        $softwareOrders = SoftwareOrder::query()->count();

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertRedirect(route('shop.payment.show', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));

        $order->refresh();
        $this->assertSame(0, $order->payments()->count());
        $this->assertSame('1400000.00', number_format((float) $order->total_amount, 2, '.', ''));
        $this->assertSame('700000.00', number_format((float) $order->items()->first()->unit_price, 2, '.', ''));
        $this->assertNotNull($order->pendingPriceReview());
        $this->assertSame($softwareOrders, SoftwareOrder::query()->count());

        $this->get(route('shop.payment.show', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertOk()
            ->assertSee('قیمت برخی از محصولات سفارش شما تغییر کرده است')
            ->assertSee('کالای تست انبار')
            ->assertSee('تأیید قیمت جدید و ادامه پرداخت')
            ->assertDontSee('پرداخت آنلاین');
    }

    public function test_customer_can_confirm_the_new_price_and_that_amount_is_sent(): void
    {
        [$order, $product] = $this->placeOrder(4, 1);
        $product->update(['regular_price' => 650000]);

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));

        $order->refresh();
        $token = $order->pendingPriceReview()['token'] ?? null;
        $this->assertNotEmpty($token);

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]), ['price_ack' => $token])->assertRedirect();

        $payment = $order->fresh()->payments()->where('status', StorePayment::STATUS_PENDING)->first();
        $this->assertNotNull($payment);
        $this->assertSame('650000.00', number_format((float) $payment->amount, 2, '.', ''));
        $this->assertSame('650000.00', number_format((float) $order->fresh()->total_amount, 2, '.', ''));
        $this->assertNull($order->fresh()->pendingPriceReview());
    }

    public function test_payment_does_not_start_when_the_new_price_is_not_confirmed(): void
    {
        [$order, $product] = $this->placeOrder(4, 1);
        $product->update(['regular_price' => 800000]);

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]), ['price_ack' => 'token-forged']);

        $this->assertSame(0, $order->fresh()->payments()->count());
        $this->assertNotNull($order->fresh()->pendingPriceReview());
        $this->assertSame(StoreOrder::PAYMENT_UNPAID, $order->fresh()->payment_status);
    }

    public function test_second_price_change_shows_a_new_warning(): void
    {
        [$order, $product] = $this->placeOrder(4, 1);
        $product->update(['regular_price' => 600000]);
        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));
        $staleToken = $order->fresh()->pendingPriceReview()['token'];

        $product->update(['regular_price' => 900000]);
        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]), ['price_ack' => $staleToken])->assertRedirect(route('shop.payment.show', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));

        $order->refresh();
        $this->assertSame(0, $order->payments()->count());
        $this->assertSame('900000.00', number_format((float) $order->total_amount, 2, '.', ''));
        $this->assertNotSame($staleToken, $order->pendingPriceReview()['token'] ?? null);
    }

    public function test_second_payment_attempt_stops_when_stock_drops(): void
    {
        [$order, $product] = $this->placeOrder(4, 2);
        $product->update(['regular_price' => 550000]);
        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));
        $token = $order->fresh()->pendingPriceReview()['token'];
        $this->setOnHand($product->id, 0);

        $this->followingRedirects()
            ->post(route('store.payment.initiate', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]), ['price_ack' => $token])
            ->assertSee('موجودی محصول کالای تست انبار به پایان رسیده است');

        $this->assertSame(0, $order->fresh()->payments()->count());
        $this->assertSame(StoreOrder::PAYMENT_UNPAID, $order->fresh()->payment_status);
        $this->assertSame(0, $this->onHand($product->id));
    }

    public function test_customer_can_reduce_quantity_to_the_available_stock(): void
    {
        [$order, $product] = $this->placeOrder(5, 3);
        $this->setOnHand($product->id, 1);
        $itemId = $order->items()->first()->id;

        Livewire::test(PaymentPage::class, [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ])->set('quantities', [$itemId => 1])
            ->call('saveQuantity', $itemId)
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(1, (int) $order->items()->first()->quantity);
        $this->assertSame('500000.00', number_format((float) $order->total_amount, 2, '.', ''));

        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));
        $this->assertSame(StorePayment::STATUS_PENDING, $payment->status);
        $this->assertSame('500000.00', number_format((float) $payment->amount, 2, '.', ''));
    }

    public function test_store_payment_does_not_create_a_software_order(): void
    {
        [$order] = $this->placeOrder(3, 1);
        $before = SoftwareOrder::query()->count();

        app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));

        $this->assertSame($before, SoftwareOrder::query()->count());
    }

    public function test_admin_can_filter_expired_and_stock_conflict_orders(): void
    {
        [$order] = $this->placeOrder(2, 1);
        $order->update(['status' => StoreOrder::STATUS_STOCK_CONFLICT, 'payment_status' => StoreOrder::PAYMENT_PAID]);

        Livewire::actingAs($this->storeAdmin())
            ->test(OrderList::class)
            ->set('statusFilter', 'stock_conflict')
            ->assertSee($order->order_number)
            ->set('statusFilter', 'expired')
            ->assertDontSee($order->order_number);
    }
}
