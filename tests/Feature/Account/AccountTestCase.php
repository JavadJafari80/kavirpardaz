<?php

namespace Tests\Feature\Account;

use Packages\Consultation\Models\ConsultationMeetingType;
use Packages\Consultation\Models\ConsultationPricingRule;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $userA;

    protected User $userB;

    protected Order $orderA;

    protected Order $orderGuest;

    protected ConsultationReservation $reservationA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userA = User::create([
            'name' => 'کاربر الف', 'last_name' => 'اول', 'email' => 'user-a@example.com',
            'phone' => '09121111111', 'password' => bcrypt('secret123'), 'email_verified_at' => now(),
        ]);
        $this->userB = User::create([
            'name' => 'کاربر ب', 'last_name' => 'دوم', 'email' => 'user-b@example.com',
            'phone' => '09122222222', 'password' => bcrypt('secret123'), 'email_verified_at' => now(),
        ]);

        $customerA = Customer::create(['full_name' => 'مشتری الف', 'mobile' => '09121111111', 'type' => 'individual', 'status' => 'active']);
        $customerB = Customer::create(['full_name' => 'مشتری ب', 'mobile' => '09122222222', 'type' => 'individual', 'status' => 'active']);

        // سفارش متصل به کاربر الف
        $this->orderA = Order::create([
            'order_number' => 'O-TEST-A1', 'tracking_code' => 'TRKA1CODE12345',
            'customer_id' => $customerA->id, 'user_id' => $this->userA->id,
            'source' => Order::SOURCE_CHECKOUT, 'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => Order::PAYMENT_UNPAID, 'fulfillment_status' => 'pending',
            'subtotal' => '1000000', 'total_amount' => '1000000', 'paid_amount' => '0.00',
        ]);
        $this->orderA->items()->create([
            'product_name_snapshot' => 'سپیدار نسخه ۵', 'sku_snapshot' => 'SEP-5',
            'quantity' => 1, 'unit_price' => 1000000, 'discount_amount' => 0, 'line_total' => 1000000,
        ]);

        // سفارش مهمان (بدون user_id) با موبایل کاربر الف
        $this->orderGuest = Order::create([
            'order_number' => 'O-TEST-G1', 'tracking_code' => 'TRKG1CODE12345',
            'customer_id' => $customerA->id, 'user_id' => null,
            'source' => Order::SOURCE_CHECKOUT, 'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => Order::PAYMENT_UNPAID, 'fulfillment_status' => 'pending',
            'subtotal' => '500000', 'total_amount' => '500000', 'paid_amount' => '0.00',
        ]);

        // رزرو مشاوره کاربر الف
        $type = ConsultationMeetingType::create(['key' => 'phone', 'title' => 'تلفنی', 'is_active' => true]);
        ConsultationPricingRule::create(['title' => 'پایه', 'rule_type' => 'meeting_type', 'match_meeting_type_id' => $type->id, 'amount' => 1000000, 'is_active' => true]);

        $this->reservationA = ConsultationReservation::create([
            'reservation_number' => 'CR-TEST-A1', 'customer_id' => $customerA->id,
            'user_id' => $this->userA->id,
            'first_name' => 'کاربر', 'last_name' => 'الف', 'mobile' => '09121111111',
            'meeting_type_id' => $type->id, 'duration_minutes' => 30,
            'starts_at' => now()->addDays(3)->setTime(10, 0),
            'ends_at' => now()->addDays(3)->setTime(10, 30),
            'amount_total' => 1000000, 'status' => ConsultationReservation::STATUS_CONFIRMED,
            'paid_at' => now(),
        ]);

        // تراکنش سفارش کاربر الف
        Payment::create([
            'transaction_reference' => 'PAY-TEST-A1', 'order_id' => $this->orderA->id,
            'customer_id' => $customerA->id, 'gateway' => 'sandbox',
            'amount' => '1000000', 'currency' => 'تومان', 'status' => Payment::STATUS_PENDING,
        ]);
    }
}
