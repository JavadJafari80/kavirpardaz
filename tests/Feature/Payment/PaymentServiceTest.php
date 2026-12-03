<?php

namespace Tests\Feature\Payment;

use Packages\Sales\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    public function test_payment_initiation_creates_pending_record(): void
    {
        $order = Order::create([
            'order_number' => 'O-TEST-001',
            'customer_id' => 1,
            'subtotal' => '1000.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1000.00',
            'paid_amount' => '0.00',
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => \App\Models\Payment::STATUS_PENDING,
        ]);

        $service = app(PaymentService::class);
        $reference = $service->generateReference();

        $this->assertStringStartsWith('PAY-', $reference);

        $payment = Payment::create([
            'transaction_reference' => $reference,
            'order_id' => $order->id,
            'customer_id' => 1,
            'gateway' => 'sadad',
            'amount' => '1000.00',
            'currency' => 'IRR',
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame('1000.00', $payment->amount);
    }

    public function test_confirm_payment_updates_order(): void
    {
        $order = Order::create([
            'order_number' => 'O-TEST-002',
            'customer_id' => 1,
            'subtotal' => '1000.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1000.00',
            'paid_amount' => '0.00',
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => \App\Models\Payment::STATUS_PENDING,
        ]);

        $payment = Payment::create([
            'transaction_reference' => 'PAY-TEST-002',
            'order_id' => $order->id,
            'customer_id' => 1,
            'gateway' => 'sadad',
            'amount' => '1000.00',
            'currency' => 'IRR',
            'status' => Payment::STATUS_PENDING,
        ]);

        app(PaymentService::class)->confirmPayment($payment, '0');

        $this->assertSame(Payment::STATUS_SUCCESS, $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
        $this->assertSame('1000.00', $order->fresh()->paid_amount);
    }

    public function test_idempotent_confirm_does_not_duplicate(): void
    {
        $order = Order::create([
            'order_number' => 'O-TEST-003',
            'customer_id' => 1,
            'subtotal' => '500.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '500.00',
            'paid_amount' => '0.00',
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => \App\Models\Payment::STATUS_PENDING,
        ]);

        $payment = Payment::create([
            'transaction_reference' => 'PAY-TEST-003',
            'order_id' => $order->id,
            'customer_id' => 1,
            'gateway' => 'sadad',
            'amount' => '500.00',
            'currency' => 'IRR',
            'status' => Payment::STATUS_PENDING,
        ]);

        app(PaymentService::class)->confirmPayment($payment, '0');
        app(PaymentService::class)->confirmPayment($payment, '0');

        $this->assertSame(Payment::STATUS_SUCCESS, $payment->fresh()->status);
        $this->assertSame('500.00', $order->fresh()->paid_amount);
    }

    public function test_callback_creates_payment_record(): void
    {
        $order = Order::create([
            'order_number' => 'O-TEST-004',
            'customer_id' => 1,
            'subtotal' => '750.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '750.00',
            'paid_amount' => '0.00',
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => \App\Models\Payment::STATUS_PENDING,
        ]);

        $payment = Payment::create([
            'transaction_reference' => 'PAY-TEST-004',
            'order_id' => $order->id,
            'customer_id' => 1,
            'gateway' => 'sadad',
            'amount' => '750.00',
            'currency' => 'IRR',
            'status' => Payment::STATUS_PENDING,
        ]);

        $data = ['Order_Id' => 'PAY-TEST-004', 'ResCode' => '0', 'Description' => 'Success'];
        $service = app(PaymentService::class);
        $result = $service->handleCallback($data, 'sig-123');

        $this->assertSame($payment->id, $result->id);
        $this->assertSame('sig-123', $result->callback_signature);
    }

    public function test_failed_payment_marks_order_failed(): void
    {
        $order = Order::create([
            'order_number' => 'O-TEST-005',
            'customer_id' => 1,
            'subtotal' => '250.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '250.00',
            'paid_amount' => '0.00',
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => \App\Models\Payment::STATUS_PENDING,
        ]);

        $payment = Payment::create([
            'transaction_reference' => 'PAY-TEST-005',
            'order_id' => $order->id,
            'customer_id' => 1,
            'gateway' => 'sadad',
            'amount' => '250.00',
            'currency' => 'IRR',
            'status' => Payment::STATUS_PENDING,
        ]);

        app(PaymentService::class)->failPayment($payment, 'Transaction declined');

        $this->assertSame(Payment::STATUS_FAILED, $payment->fresh()->status);
        $this->assertSame(Order::PAYMENT_FAILED, $order->fresh()->payment_status);
    }
}
