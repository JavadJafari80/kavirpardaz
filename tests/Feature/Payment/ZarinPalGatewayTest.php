<?php

namespace Tests\Feature\Payment;

use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use App\Services\Payment\Gateways\ZarinPalGateway;
use App\Services\Payment\PaymentSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ZarinPalGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payment.default_gateway' => 'zarinpal',
            'payment.zarinpal.merchant_id' => '00000000-0000-0000-0000-000000000000',
            'payment.zarinpal.sandbox' => true,
            'payment.zarinpal.currency' => 'IRR',
        ]);
    }

    public function test_create_payment_request_redirects_to_start_pay_and_stores_authority(): void
    {
        Http::fake([
            'sandbox.zarinpal.com/*' => Http::response([
                'data' => [
                    'code' => 100,
                    'message' => 'Success',
                    'authority' => 'A0000000000000000000000000000TEST1',
                    'fee_type' => 'Merchant',
                    'fee' => 0,
                ],
                'errors' => [],
            ], 200),
        ]);

        $payment = $this->makePendingPayment();

        $handoff = app(ZarinPalGateway::class)->createPaymentRequest(
            $payment,
            route('payment.return', ['payment' => $payment->id])
        );

        $this->assertSame('GET', $handoff['method']);
        $this->assertStringContainsString('A0000000000000000000000000000TEST1', $handoff['redirect_url']);
        $this->assertSame('A0000000000000000000000000000TEST1', $payment->fresh()->gateway_transaction_id);
    }

    public function test_verify_payment_succeeds_with_ref_id(): void
    {
        Http::fake([
            'sandbox.zarinpal.com/*' => Http::response([
                'data' => [
                    'code' => 100,
                    'message' => 'Verified',
                    'ref_id' => 987654321,
                    'card_pan' => '502229******5995',
                ],
                'errors' => [],
            ], 200),
        ]);

        $payment = $this->makePendingPayment([
            'gateway_transaction_id' => 'A0000000000000000000000000000TEST1',
        ]);

        $result = app(ZarinPalGateway::class)->verifyPayment($payment, [
            'Status' => 'OK',
            'Authority' => 'A0000000000000000000000000000TEST1',
        ]);

        $this->assertTrue($result->success);
        $this->assertSame('987654321', $result->gatewayTransactionId);
    }

    public function test_verify_payment_cancels_when_status_nok(): void
    {
        Http::fake();

        $payment = $this->makePendingPayment([
            'gateway_transaction_id' => 'A0000000000000000000000000000TEST1',
        ]);

        $result = app(ZarinPalGateway::class)->verifyPayment($payment, [
            'Status' => 'NOK',
            'Authority' => 'A0000000000000000000000000000TEST1',
        ]);

        $this->assertFalse($result->success);
        $this->assertTrue($result->cancelled);
        Http::assertNothingSent();
    }

    public function test_gateway_manager_registers_zarinpal(): void
    {
        $registered = app(\App\Services\Payment\GatewayManager::class)->registered();

        $this->assertArrayHasKey(PaymentSettings::GATEWAY_ZARINPAL, $registered);
    }

    private function makePendingPayment(array $overrides = []): Payment
    {
        $customer = Customer::create([
            'full_name' => 'خریدار تست',
            'mobile' => '09120000000',
            'type' => 'individual',
            'status' => 'active',
        ]);

        $order = Order::create([
            'order_number' => 'O-ZP-'.uniqid(),
            'customer_id' => $customer->id,
            'subtotal' => '1100.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1100.00',
            'paid_amount' => '0.00',
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => Order::PAYMENT_UNPAID,
        ]);

        return Payment::create(array_merge([
            'transaction_reference' => 'TEST-REF-'.uniqid(),
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'gateway' => 'zarinpal',
            'amount' => 1100,
            'currency' => 'IRR',
            'status' => Payment::STATUS_PENDING,
        ], $overrides));
    }
}
