<?php

namespace Tests\Feature\Payment;

use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentReturnRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_return_is_not_swallowed_by_checkout_payment_route(): void
    {
        config([
            'payment.default_gateway' => 'zarinpal',
            'payment.zarinpal.merchant_id' => '00000000-0000-0000-0000-000000000000',
            'payment.zarinpal.sandbox' => true,
        ]);

        Http::fake([
            'sandbox.zarinpal.com/*' => Http::response([
                'data' => [
                    'code' => 100,
                    'message' => 'Verified',
                    'ref_id' => 123456,
                ],
                'errors' => [],
            ], 200),
        ]);

        $customer = Customer::create([
            'full_name' => 'تست',
            'mobile' => '09121112233',
            'type' => 'individual',
            'status' => 'active',
        ]);

        $order = Order::create([
            'order_number' => 'O-RET-001',
            'tracking_code' => 'trk-return-test-001',
            'customer_id' => $customer->id,
            'subtotal' => '1100.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1100.00',
            'paid_amount' => '0.00',
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => Order::PAYMENT_UNPAID,
        ]);

        $payment = Payment::create([
            'transaction_reference' => 'PAY-RET-001',
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'gateway' => 'zarinpal',
            'amount' => 1100,
            'currency' => 'IRR',
            'status' => Payment::STATUS_PENDING,
            'gateway_transaction_id' => 'S000000000000000000000000000000vvqjv',
        ]);

        $response = $this->get('/payment/return/'.$payment->id.'?Authority=S000000000000000000000000000000vvqjv&Status=OK');

        $response->assertRedirect();
        $this->assertSame(Payment::STATUS_SUCCESS, $payment->fresh()->status);
    }
}
