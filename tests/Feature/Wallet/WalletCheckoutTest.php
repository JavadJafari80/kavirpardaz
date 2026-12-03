<?php

namespace Tests\Feature\Wallet;

use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletHold;
use App\Models\WalletTransaction;
use App\Services\PaymentService;
use App\Services\Wallet\WalletCheckoutService;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WalletCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(User $user, string $amount = '200000.00', string $source = Order::SOURCE_CHECKOUT): Order
    {
        $customer = Customer::create([
            'full_name' => $user->name,
            'mobile' => $user->phone ?: ('09'.str_pad((string) $user->id, 9, '0', STR_PAD_LEFT)),
            'type' => 'individual',
            'status' => 'active',
        ]);

        return Order::create([
            'order_number' => 'O-W-'.uniqid(),
            'tracking_code' => strtoupper(substr(md5(uniqid('', true)), 0, 12)),
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'source' => $source,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => Order::PAYMENT_UNPAID,
            'fulfillment_status' => Order::FULFILLMENT_PENDING,
            'subtotal' => $amount,
            'total_amount' => $amount,
            'paid_amount' => '0.00',
            'buyer_mobile' => $user->phone,
        ]);
    }

    public function test_full_wallet_payment_marks_order_paid(): void
    {
        $user = User::factory()->create(['phone' => '09123334455']);
        app(WalletLedgerService::class)->credit($user, '200000.00', WalletTransaction::TYPE_MANUAL_CREDIT, 'seed', 'seed-full');
        $order = $this->makeOrder($user, '200000.00');

        $result = app(WalletCheckoutService::class)->apply($user, $order);

        $this->assertTrue($result['fully_paid']);
        $this->assertSame('0.00', $result['gateway_amount']);
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
        $this->assertSame('0.00', app(WalletService::class)->availableBalance($user));
    }

    public function test_partial_wallet_hold_then_capture_on_gateway_success(): void
    {
        $user = User::factory()->create(['phone' => '09123334456']);
        app(WalletLedgerService::class)->credit($user, '50000.00', WalletTransaction::TYPE_MANUAL_CREDIT, 'seed', 'seed-partial');
        $order = $this->makeOrder($user, '200000.00');

        $result = app(WalletCheckoutService::class)->apply($user, $order);
        $this->assertFalse($result['fully_paid']);
        $this->assertSame('150000.00', $result['gateway_amount']);
        $this->assertSame(WalletHold::STATUS_HELD, $result['hold']->status);
        $this->assertSame('0.00', app(WalletService::class)->availableBalance($user));
        $this->assertSame('50000.00', (string) $user->wallet->fresh()->held_balance);

        $payment = Payment::create([
            'transaction_reference' => 'PAY-W-HYBRID-1',
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'gateway' => 'log',
            'amount' => '150000.00',
            'currency' => 'IRR',
            'status' => Payment::STATUS_PENDING,
        ]);

        app(PaymentService::class)->confirmPayment($payment);

        $order->refresh();
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(WalletHold::STATUS_CAPTURED, $result['hold']->fresh()->status);
        $this->assertSame('0.00', (string) $user->wallet->fresh()->held_balance);
        $this->assertSame('0.00', app(WalletService::class)->availableBalance($user));
    }

    public function test_failed_gateway_releases_hold(): void
    {
        $user = User::factory()->create(['phone' => '09123334457']);
        app(WalletLedgerService::class)->credit($user, '80000.00', WalletTransaction::TYPE_MANUAL_CREDIT, 'seed', 'seed-fail');
        $order = $this->makeOrder($user, '200000.00');

        $result = app(WalletCheckoutService::class)->apply($user, $order);
        $payment = Payment::create([
            'transaction_reference' => 'PAY-W-FAIL-1',
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'gateway' => 'log',
            'amount' => '120000.00',
            'currency' => 'IRR',
            'status' => Payment::STATUS_PENDING,
        ]);

        app(PaymentService::class)->failPayment($payment, 'denied');

        $this->assertSame(WalletHold::STATUS_RELEASED, $result['hold']->fresh()->status);
        $this->assertSame('80000.00', app(WalletService::class)->availableBalance($user));
    }

    public function test_idor_other_user_cannot_spend_wallet_on_foreign_order(): void
    {
        $owner = User::factory()->create(['phone' => '09120000001']);
        $attacker = User::factory()->create(['phone' => '09120000002']);
        app(WalletLedgerService::class)->credit($attacker, '500000.00', WalletTransaction::TYPE_MANUAL_CREDIT, 'seed', 'seed-idor');
        $order = $this->makeOrder($owner, '100000.00');

        $this->expectException(ValidationException::class);
        app(WalletCheckoutService::class)->apply($attacker, $order);
    }

    public function test_hardware_orders_not_eligible(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, '100000.00', Order::SOURCE_HARDWARE);
        $this->assertFalse(app(WalletCheckoutService::class)->isEligibleOrder($order));
    }

    public function test_initiate_endpoint_full_wallet_pay(): void
    {
        $user = User::factory()->create(['phone' => '09125556677']);
        app(WalletLedgerService::class)->credit($user, '100000.00', WalletTransaction::TYPE_MANUAL_CREDIT, 'seed', 'seed-http');
        $order = $this->makeOrder($user, '100000.00');

        $this->actingAs($user)
            ->post(route('payment.initiate', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]), ['use_wallet' => 1])
            ->assertRedirect(route('checkout.result', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]));

        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
    }
}
