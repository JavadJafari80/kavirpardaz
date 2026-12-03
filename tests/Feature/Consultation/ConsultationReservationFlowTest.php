<?php

namespace Tests\Feature\Consultation;

use Packages\Consultation\Models\ConsultationBlockedSlot;
use Packages\Consultation\Models\ConsultationPricingRule;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Services\ConsultationReservationService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * سناریوهای ۱، ۲، ۳، ۴، ۱۲، ۱۶ مأموریت — رزرو تلفنی/آنلاین/حضوری، چندموضوعی،
 * رزرو هم‌زمان، لغو و تغییر زمان
 */
class ConsultationReservationFlowTest extends ConsultationTestCase
{
    private ConsultationReservationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ConsultationReservationService::class);
        $this->clearPricingRules();
        ConsultationPricingRule::create(['title' => 'پایه ۳۰', 'rule_type' => 'duration', 'match_duration_id' => $this->seedBase()['d30']->id, 'amount' => 3500000, 'is_active' => true]);
    }

    private function bookingData(array $data, array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'مریم', 'last_name' => 'احمدی', 'mobile' => '09122220000',
            'company_name' => null, 'business_type' => null, 'city' => 'مشهد', 'job_title' => null,
            'email' => null, 'customer_note' => null,
            'topic_ids' => [$data['topicA']->id],
            'meeting_type_key' => 'phone',
            'duration_minutes' => 30,
            'starts_at' => $data['saturday']->format('Y-m-d H:i:s'),
        ], $overrides);
    }

    /** سناریو ۱: ثبت رزرو تلفنی */
    public function test_create_phone_reservation(): void
    {
        $data = $this->seedBase();
        $reservation = $this->service->createFromBooking($this->bookingData($data));

        $this->assertEquals(ConsultationReservation::STATUS_PENDING_PAYMENT, $reservation->status);
        $this->assertEquals('phone', $reservation->meetingType->key);
        $this->assertNotNull($reservation->payment_deadline_at);
        $this->assertNotNull($reservation->customer_id);
        $this->assertStringStartsWith('CR-', $reservation->reservation_number);
        $this->assertEquals(3500000, $reservation->amount_total);
    }

    /** سناریو ۲: ثبت رزرو آنلاین */
    public function test_create_online_reservation(): void
    {
        $data = $this->seedBase();
        $reservation = $this->service->createFromBooking($this->bookingData($data, ['meeting_type_key' => 'online']));
        $this->assertEquals('online', $reservation->meetingType->key);
    }

    /** سناریو ۳: ثبت رزرو حضوری */
    public function test_create_in_person_reservation(): void
    {
        $data = $this->seedBase();
        $reservation = $this->service->createFromBooking($this->bookingData($data, ['meeting_type_key' => 'in_person']));
        $this->assertEquals('in_person', $reservation->meetingType->key);
    }

    /** سناریو ۴: انتخاب چند موضوع — pivot با snapshot عنوان */
    public function test_multi_topic_reservation(): void
    {
        $data = $this->seedBase();
        $reservation = $this->service->createFromBooking($this->bookingData($data, [
            'topic_ids' => [$data['topicA']->id, $data['topicC']->id],
        ]));

        $this->assertCount(2, $reservation->topics);
        $this->assertEquals('موضوع الف', $reservation->topics->first()->title_snapshot);
    }

    /** موبایل نامعتبر رد می‌شود */
    public function test_invalid_mobile_rejected(): void
    {
        $data = $this->seedBase();
        $this->expectException(ValidationException::class);
        $this->service->createFromBooking($this->bookingData($data, ['mobile' => '09122']));
    }

    /** نوع غیرفعال رد می‌شود */
    public function test_inactive_type_rejected(): void
    {
        $data = $this->seedBase();
        $data['phone']->update(['is_active' => false]);
        $this->expectException(ValidationException::class);
        $this->service->createFromBooking($this->bookingData($data));
    }

    /** سناریو ۱۲: جلوگیری از رزرو هم‌زمان — رزرو دوم روی همان بازه با ظرفیت ۱ رد می‌شود */
    public function test_concurrent_booking_prevented(): void
    {
        $data = $this->seedBase();
        $this->service->createFromBooking($this->bookingData($data, ['mobile' => '09122220001']));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('رزرو شد');
        $this->service->createFromBooking($this->bookingData($data, ['mobile' => '09122220002']));
    }

    /** سناریو ۱۶: لغو و تغییر زمان جلسه — تغییر زمان ظرفیت بازه جدید را بررسی می‌کند */
    public function test_reschedule_checks_capacity(): void
    {
        $data = $this->seedBase();
        $reservation = $this->service->createFromBooking($this->bookingData($data));

        // تغییر به ساعت ۱۲ همان روز — آزاد است
        $newTime = $data['saturday']->copy()->setTime(12, 0);
        $updated = $this->service->reschedule($reservation, $newTime, null, 'درخواست مشتری');
        $this->assertTrue($updated->starts_at->equalTo($newTime));
        $this->assertTrue($updated->statusHistories()->where('note', 'like', '%تغییر زمان%')->exists());
    }

    /** تغییر زمان به بازه اشغال‌شده رد می‌شود */
    public function test_reschedule_to_occupied_slot_rejected(): void
    {
        $data = $this->seedBase();
        $this->service->createFromBooking($this->bookingData($data, ['mobile' => '09122220001']));

        $second = $this->service->createFromBooking($this->bookingData($data, [
            'mobile' => '09122220002',
            'starts_at' => $data['saturday']->copy()->setTime(14, 0)->format('Y-m-d H:i:s'),
        ]));

        $this->expectException(ValidationException::class);
        $this->service->reschedule($second, $data['saturday']->copy()->setTime(10, 0));
    }

    /** لغو رزرو → وضعیت cancelled و زمان آزاد */
    public function test_cancel_frees_slot(): void
    {
        $data = $this->seedBase();
        $reservation = $this->service->createFromBooking($this->bookingData($data));

        $this->service->transition($reservation, ConsultationReservation::STATUS_CANCELLED, null, 'لغو تست');
        $this->assertEquals(ConsultationReservation::STATUS_CANCELLED, $reservation->fresh()->status);

        // حالا همان ساعت قابل رزرو است
        $second = $this->service->createFromBooking($this->bookingData($data, ['mobile' => '09122220002']));
        $this->assertEquals($reservation->starts_at->format('H:i'), $second->starts_at->format('H:i'));
    }

    /** گذارهای غیرمجاز رد می‌شوند */
    public function test_invalid_transition_rejected(): void
    {
        $data = $this->seedBase();
        $reservation = $this->service->createFromBooking($this->bookingData($data));

        // از pending_payment مستقیماً به completed نمی‌توان رفت
        $this->expectException(ValidationException::class);
        $this->service->transition($reservation, ConsultationReservation::STATUS_COMPLETED);
    }

    /** رزرو دستی مدیر — قطعی بدون پرداخت */
    public function test_admin_manual_reservation_confirmed(): void
    {
        $data = $this->seedBase();
        $admin = \App\Models\User::create(['name' => 'مدیر مشاوره', 'email' => 'consult-admin@example.com', 'password' => bcrypt('secret123')]);

        $reservation = $this->service->createFromAdmin([
            'first_name' => 'جلسه', 'last_name' => 'داخلی', 'mobile' => '09123330000',
            'meeting_type_key' => 'in_person',
            'duration_minutes' => 30,
            'starts_at' => $data['saturday']->format('Y-m-d H:i:s'),
            'topic_ids' => [$data['topicA']->id],
            'admin_note' => 'جلسه داخلی فروش',
        ], $admin);

        $this->assertEquals(ConsultationReservation::STATUS_CONFIRMED, $reservation->status);
        $this->assertEquals(ConsultationReservation::SOURCE_ADMIN, $reservation->source);
        $this->assertNull($reservation->order_id);
    }
}
