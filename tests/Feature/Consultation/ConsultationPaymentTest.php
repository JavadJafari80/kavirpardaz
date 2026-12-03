<?php

namespace Tests\Feature\Consultation;

use Packages\Consultation\Models\ConsultationPricingRule;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use Packages\Consultation\Services\ConsultationPaymentCoordinator;
use Packages\Consultation\Services\ConsultationReservationService;
use App\Services\PaymentService;

/**
 * سناریوهای ۱۳، ۱۴، ۱۵ مأموریت — اتصال به زیرساخت پرداخت موجود:
 * سفارش + تراکنش + تأیید/ناموفق + انقضا + idempotency
 */
class ConsultationPaymentTest extends ConsultationTestCase
{
    private ConsultationReservationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ConsultationReservationService::class);
        $this->clearPricingRules();
    }

    private function makeReservation(array $data): ConsultationReservation
    {
        ConsultationPricingRule::create(['title' => 'پایه', 'rule_type' => 'duration', 'match_duration_id' => $data['d30']->id, 'amount' => 3500000, 'is_active' => true]);

        return $this->service->createFromBooking([
            'first_name' => 'سارا', 'last_name' => 'محمدی', 'mobile' => '09124440000',
            'topic_ids' => [$data['topicA']->id],
            'meeting_type_key' => 'phone',
            'duration_minutes' => 30,
            'starts_at' => $data['saturday']->format('Y-m-d H:i:s'),
        ]);
    }

    /** سناریو ۱۳: پرداخت موفق → سفارش پرداخت‌شده + رزرو قطعی + idempotent */
    public function test_successful_payment_confirms_reservation(): void
    {
        $data = $this->seedBase();
        $reservation = $this->makeReservation($data);

        // سفارش از زیرساخت موجود
        $coordinator = app(ConsultationPaymentCoordinator::class);
        $order = $coordinator->ensureOrder($reservation);

        $this->assertEquals(Order::SOURCE_CONSULTATION, $order->source);
        $this->assertEquals($reservation->amount_total, (int) $order->total_amount);
        $this->assertEquals($reservation->id, $reservation->fresh()->order_id);
        $this->assertCount(1, $order->items);

        // ensureOrder دوباره → سفارش تکراری نمی‌سازد
        $orderAgain = $coordinator->ensureOrder($reservation);
        $this->assertEquals($order->id, $orderAgain->id);

        // پرداخت موفق (مانند کال‌بک درگاه) — با مبلغ تطبیقی
        $payment = Payment::create([
            'transaction_reference' => app(PaymentService::class)->generateReference(),
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'gateway' => 'sandbox',
            'amount' => $order->total_amount,
            'currency' => 'تومان',
            'status' => Payment::STATUS_PENDING,
        ]);

        app(PaymentService::class)->confirmPayment($payment);
        $order->refresh();

        $this->assertEquals(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertEquals(ConsultationReservation::STATUS_CONFIRMED, $reservation->fresh()->status);
        $this->assertNotNull($reservation->fresh()->paid_at);

        // تأیید دوباره (کال‌بک تکراری) → وضعیت رزرو تغییر نمی‌کند و تاریخچه تکراری نمی‌سازد
        $historyCount = $reservation->statusHistories()->count();
        app(PaymentService::class)->confirmPayment($payment);
        $this->assertEquals($historyCount, $reservation->statusHistories()->count());
    }

    /** سناریو ۱۴: پرداخت ناموفق → رزرو همچنان در انتظار و زمان اشغال تا پایان مهلت */
    public function test_failed_payment_keeps_pending(): void
    {
        $data = $this->seedBase();
        $reservation = $this->makeReservation($data);

        $coordinator = app(ConsultationPaymentCoordinator::class);
        $order = $coordinator->ensureOrder($reservation);

        $payment = Payment::create([
            'transaction_reference' => app(PaymentService::class)->generateReference(),
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'gateway' => 'sandbox',
            'amount' => $order->total_amount,
            'currency' => 'تومان',
            'status' => Payment::STATUS_PENDING,
        ]);

        app(PaymentService::class)->failPayment($payment, 'کد خطای درگاه');

        $order->refresh();
        $this->assertEquals(Order::PAYMENT_FAILED, $order->payment_status);
        $reservation->refresh();
        $this->assertEquals(ConsultationReservation::STATUS_PENDING_PAYMENT, $reservation->status);
        $this->assertTrue($reservation->hasPayableOrder());
    }

    /** انقضای مهلت → رزرو expired و زمان آزاد — سناریو ۱۵ */
    public function test_expiry_after_deadline(): void
    {
        $data = $this->seedBase();
        $reservation = $this->makeReservation($data);
        $slotTime = $reservation->starts_at->format('H:i');

        $reservation->update(['payment_deadline_at' => now()->subMinute()]);

        $expiredCount = $this->service->expirePending();
        $this->assertEquals(1, $expiredCount);
        $reservation->refresh();
        $this->assertEquals(ConsultationReservation::STATUS_EXPIRED, $reservation->status);

        // زمان آزاد شده — رزرو جدید روی همان ساعت ممکن است
        $second = $this->service->createFromBooking([
            'first_name' => 'دیگری', 'last_name' => 'مشتری', 'mobile' => '09124440001',
            'topic_ids' => [$data['topicA']->id],
            'meeting_type_key' => 'phone',
            'duration_minutes' => 30,
            'starts_at' => $data['saturday']->format('Y-m-d H:i:s'),
        ]);
        $this->assertEquals($slotTime, $second->starts_at->format('H:i'));
    }

    /** مبلغ سفارش همیشه از snapshot سرور است — مبلغ مرورگر معتبر نیست */
    public function test_order_amount_from_server_snapshot(): void
    {
        $data = $this->seedBase();
        $reservation = $this->makeReservation($data);

        $order = app(ConsultationPaymentCoordinator::class)->ensureOrder($reservation);

        $this->assertEquals($reservation->pricing_snapshot['total'], (int) $order->total_amount);
        $this->assertEquals(3500000, (int) $order->total_amount);
    }
}
