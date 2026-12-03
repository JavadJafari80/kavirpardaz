<?php

namespace Tests\Feature\Store;

use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StorePayment;
use Packages\Store\Models\StoreShippingMethod;
use App\Models\User;
use App\Services\Payment\Gateways\SandboxGateway;
use App\Services\Payment\PaymentSettings;
use Packages\Store\Services\StoreCartService;
use Packages\Store\Services\StoreCheckoutService;
use Packages\Store\Services\StoreInventoryService;
use Packages\Store\Services\StorePaymentService;
use Packages\Store\Services\StoreStockReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class StorePaymentSecurityTest extends StoreTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('payment.default_gateway', PaymentSettings::GATEWAY_SANDBOX);
        Config::set('payment.sandbox.secret', 'store-payment-security-secret');
    }

    private function shipping(): StoreShippingMethod
    {
        return StoreShippingMethod::create([
            'name' => 'پست تست',
            'code' => 'post-sec-'.uniqid(),
            'type' => 'post',
            'base_price' => 10000,
            'price_per_kg' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function createPayableOrder(?User $user = null, array $buyer = []): StoreOrder
    {
        $product = $this->makePublishedProduct(['stock_qty' => 20, 'regular_price' => 250000]);
        app(StoreInventoryService::class)->syncProductQty($product, 20, null, 'seed');

        $request = Request::create('/shop/cart', 'GET');
        $request->setLaravelSession($this->app['session']->driver());

        $carts = app(StoreCartService::class);
        $cart = $carts->resolveCart($request);
        $carts->addItem($cart, $product->id, 1);

        return app(StoreCheckoutService::class)->createOrderFromCart(
            $cart->fresh('items'),
            [
                'name' => $buyer['name'] ?? 'خریدار تست',
                'mobile' => $buyer['mobile'] ?? '09121234567',
            ],
            [
                'province' => 'تهران',
                'city' => 'تهران',
                'postal_code' => '1234567890',
                'address_line' => 'خیابان تست',
                'full_name' => $buyer['name'] ?? 'خریدار تست',
                'mobile' => $buyer['mobile'] ?? '09121234567',
            ],
            $this->shipping()->id,
            null,
            $user
        );
    }

    private function signedCallback(StorePayment $payment, string $result = 'success'): array
    {
        $gateway = app(SandboxGateway::class);

        return [
            'reference' => $payment->transaction_reference,
            'result' => $result,
            'signature' => $gateway->sign($payment->transaction_reference, $result),
        ];
    }

    public function test_initiate_route_requires_post_and_web_middleware(): void
    {
        $order = $this->createPayableOrder();

        $this->get(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertStatus(405);

        $middleware = $this->app['router']->getRoutes()->getByName('store.payment.initiate')->gatherMiddleware();
        $this->assertContains('web', $middleware);
    }

    public function test_guest_can_pay_guest_order_with_tracking(): void
    {
        $order = $this->createPayableOrder(null);

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
            'amount' => '1',
        ]))->assertRedirect();

        $payment = $order->fresh()->payments()->latest('id')->first();
        $this->assertNotNull($payment);
        $this->assertSame((string) $order->total_amount, (string) $payment->amount);
        $this->assertNotSame('1', (string) $payment->amount);
    }

    public function test_other_authenticated_user_cannot_pay_foreign_order(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $intruder = User::factory()->create(['email_verified_at' => now()]);
        $order = $this->createPayableOrder($owner);

        $this->actingAs($intruder)
            ->post(route('store.payment.initiate', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]))
            ->assertRedirect(route('shop.payment.result', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]));

        $this->assertSame(0, $order->fresh()->payments()->count());
    }

    public function test_guest_cannot_pay_user_bound_order_without_auth(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $order = $this->createPayableOrder($owner);

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertRedirect(route('shop.payment.result', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));

        $this->assertSame(0, $order->fresh()->payments()->count());
    }

    public function test_owner_can_pay_own_order(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $order = $this->createPayableOrder($owner);

        $this->actingAs($owner)
            ->post(route('store.payment.initiate', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]))
            ->assertRedirect();

        $this->assertSame(1, $order->fresh()->payments()->count());
    }

    public function test_request_amount_is_ignored(): void
    {
        $order = $this->createPayableOrder();
        $expected = (string) $order->total_amount;

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]), [
            'amount' => '1',
            'total_amount' => '1',
            'paid_amount' => '1',
        ])->assertRedirect();

        $payment = $order->fresh()->payments()->first();
        $this->assertSame($expected, (string) $payment->amount);
    }

    public function test_duplicate_initiate_reuses_pending_payment(): void
    {
        $order = $this->createPayableOrder();

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertRedirect();

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertRedirect();

        $this->assertSame(1, $order->fresh()->payments()->count());
        $this->assertSame(1, $order->fresh()->payments()->where('status', StorePayment::STATUS_PENDING)->count());
    }

    public function test_sequential_concurrent_style_initiate_stays_single_pending(): void
    {
        $order = $this->createPayableOrder();
        $svc = app(StorePaymentService::class);
        $reservations = app(StoreStockReservationService::class);

        $p1 = $svc->initiate($order, $reservations);
        $p2 = $svc->initiate($order->fresh(), $reservations);

        $this->assertSame($p1->id, $p2->id);
        $this->assertSame(1, StorePayment::where('store_order_id', $order->id)->count());
    }

    public function test_fake_callback_does_not_mark_paid(): void
    {
        $order = $this->createPayableOrder();
        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));

        $this->post(route('store.payment.callback'), [
            'reference' => $payment->transaction_reference,
            'result' => 'success',
            'signature' => 'forged-signature',
        ])->assertRedirect();

        $this->assertSame(StorePayment::STATUS_FAILED, $payment->fresh()->status);
        $this->assertNotSame(StoreOrder::PAYMENT_PAID, $order->fresh()->payment_status);
        $this->assertNotSame(StoreOrder::STATUS_PAID, $order->fresh()->status);
    }

    public function test_duplicate_successful_callback_is_idempotent(): void
    {
        $order = $this->createPayableOrder();
        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));
        $payload = $this->signedCallback($payment);

        $this->post(route('store.payment.callback'), $payload)->assertRedirect();
        $this->assertSame(StoreOrder::STATUS_PAID, $order->fresh()->status);

        $paidAt = $payment->fresh()->paid_at;
        $this->post(route('store.payment.callback'), $payload)->assertRedirect();

        $this->assertSame(StorePayment::STATUS_SUCCESS, $payment->fresh()->status);
        $this->assertSame(1, $order->fresh()->payments()->where('status', StorePayment::STATUS_SUCCESS)->count());
        $this->assertTrue($paidAt->equalTo($payment->fresh()->paid_at));
    }

    public function test_confirm_rejects_amount_mismatch(): void
    {
        $order = $this->createPayableOrder();
        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));

        DB::table('store_payments')->where('id', $payment->id)->update(['amount' => 1]);

        app(StorePaymentService::class)->confirmPayment($payment->fresh(), null, 'TX-MISMATCH', ['raw' => true]);

        $this->assertSame(StorePayment::STATUS_FAILED, $payment->fresh()->status);
        $this->assertNotSame(StoreOrder::STATUS_PAID, $order->fresh()->status);
    }

    public function test_verify_with_wrong_transaction_reference_fails(): void
    {
        $order = $this->createPayableOrder();
        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));
        $gateway = app(SandboxGateway::class);

        $result = $gateway->verifyPayment($payment, [
            'reference' => 'WRONG-REF',
            'result' => 'success',
            'signature' => $gateway->sign('WRONG-REF', 'success'),
        ]);

        $this->assertFalse($result->success);
        app(StorePaymentService::class)->failPayment($payment, $result->message);

        $this->assertSame(StorePayment::STATUS_FAILED, $payment->fresh()->status);
        $this->assertNotSame(StoreOrder::STATUS_PAID, $order->fresh()->status);
    }

    public function test_gateway_create_failure_does_not_leave_success(): void
    {
        $order = $this->createPayableOrder();

        $gateway = \Mockery::mock(SandboxGateway::class)->makePartial();
        $gateway->shouldReceive('createPaymentRequest')
            ->once()
            ->andThrow(new \RuntimeException('gateway unreachable'));
        $this->app->instance(SandboxGateway::class, $gateway);

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertRedirect(route('shop.payment.result', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));

        $payment = $order->fresh()->payments()->latest('id')->first();
        $this->assertNotNull($payment);
        $this->assertSame(StorePayment::STATUS_FAILED, $payment->status);
        $this->assertNotSame(StoreOrder::STATUS_PAID, $order->fresh()->status);
    }

    public function test_cancelled_order_cannot_be_paid(): void
    {
        $order = $this->createPayableOrder();
        $order->update(['status' => StoreOrder::STATUS_CANCELLED]);

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]))->assertRedirect();

        $this->assertSame(0, $order->fresh()->payments()->count());
    }

    public function test_successful_payment_updates_order_status(): void
    {
        $order = $this->createPayableOrder();
        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));

        $this->post(route('store.payment.callback'), $this->signedCallback($payment))->assertRedirect();

        $order->refresh();
        $payment->refresh();

        $this->assertSame(StorePayment::STATUS_SUCCESS, $payment->status);
        $this->assertSame(StoreOrder::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(StoreOrder::STATUS_PAID, $order->status);
        $this->assertSame((string) $order->total_amount, (string) $order->paid_amount);
    }

    public function test_return_uses_transaction_reference_not_numeric_id(): void
    {
        $order = $this->createPayableOrder();
        $payment = app(StorePaymentService::class)->initiate($order, app(StoreStockReservationService::class));

        $this->get(route('store.payment.return', ['storePayment' => $payment->id]))
            ->assertNotFound();

        $this->get(route('store.payment.return', ['storePayment' => $payment->transaction_reference]))
            ->assertRedirect();
    }

    public function test_wrong_tracking_cannot_initiate(): void
    {
        $order = $this->createPayableOrder();

        $this->post(route('store.payment.initiate', [
            'orderNumber' => $order->order_number,
            'trackingCode' => 'WRONGTRACK12',
        ]))->assertRedirect();

        $this->assertSame(0, $order->fresh()->payments()->count());
    }
}
