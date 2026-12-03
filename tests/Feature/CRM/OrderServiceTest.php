<?php

namespace Tests\Feature\CRM;

use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use Packages\Sales\Models\Quote;
use Packages\Sales\Models\QuoteItem;
use App\Models\User;
use Packages\Sales\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_creation_from_quote(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $customer = \Packages\Customers\Models\Customer::create([
            'full_name' => 'علی محمدی',
            'mobile' => '09123456789',
            'type' => Customer::TYPE_INDIVIDUAL,
            'status' => Customer::STATUS_ACTIVE,
        ]);

        $quote = Quote::create([
            'quote_number' => 'Q-TEST-001',
            'customer_id' => $customer->id,
            'customer_name' => 'علی محمدی',
            'status' => Quote::STATUS_ACCEPTED,
            'subtotal' => '1000.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1000.00',
            'created_by' => $user->id,
        ]);

        QuoteItem::create([
            'quote_id' => $quote->id,
            'product_name_snapshot' => 'محصول تست',
            'quantity' => 1,
            'unit_price' => '1000.00',
            'discount_amount' => '0.00',
            'line_total' => '1000.00',
        ]);

        $service = app(OrderService::class);
        $order = $service->createFromQuote($quote);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'quote_id' => $quote->id,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'total_amount' => '1000.00',
        ]);

        $this->assertDatabaseHas('quotes', [
            'id' => $quote->id,
            'status' => Quote::STATUS_CONVERTED,
            'converted_order_id' => $order->id,
        ]);

        $this->assertCount(1, $order->items);
    }

    public function test_order_state_transition_is_validated(): void
    {
        $order = Order::create([
            'order_number' => 'O-TEST-002',
            'customer_id' => 1,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => \App\Models\Payment::STATUS_PENDING,
            'subtotal' => '500.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '500.00',
            'paid_amount' => '0.00',
        ]);

        $this->assertTrue($order->canTransitionTo(Order::STATUS_PAYMENT_PROCESSING));
        $this->assertTrue($order->canTransitionTo(Order::STATUS_CANCELLED));
        $this->assertFalse($order->canTransitionTo(Order::STATUS_COMPLETED));
    }

    public function test_order_number_format(): void
    {
        $service = app(OrderService::class);
        $number = $service->generateOrderNumber();

        $this->assertStringStartsWith('O-', $number);
        $this->assertStringContainsString(now()->format('Ymd'), $number);
    }
}
