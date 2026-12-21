<?php

namespace Tests\Feature\Consultation;

use Livewire\Livewire;
use Packages\Consultation\Http\Livewire\ConsultationBooking;
use Packages\Consultation\Models\ConsultationBlockedSlot;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Models\ConsultationWorkingHour;
use Packages\Consultation\Services\ConsultationAvailabilityService;
use Packages\Consultation\Services\ConsultationReservationService;
use Carbon\Carbon;

/**
 * سناریوهای ۱۰، ۱۱، ۱۲، ۱۵ مأموریت — موتور زمان‌بندی و رزرو هم‌زمان
 */
class ConsultationAvailabilityTest extends ConsultationTestCase
{
    private ConsultationAvailabilityService $availability;

    protected function setUp(): void
    {
        parent::setUp();
        $this->availability = app(ConsultationAvailabilityService::class);
        $this->clearPricingRules();
        \Packages\Settings\Helpers\SettingsHelper::set('consultation_default_price', 1000000, 'integer');
    }

    /** سناریو ۱۰: رزرو زمان آزاد + نمایش ساعت‌های آزاد */
    public function test_free_slot_available(): void
    {
        $data = $this->seedBase();
        $slots = $this->availability->slotsFor($data['saturday'], 30);

        $this->assertFalse($slots['closed']);
        $this->assertNotEmpty($slots['slots']);
        $this->assertEquals('09:00', $slots['slots'][0]['start']);
        $this->assertEquals(1, $slots['slots'][0]['remaining']);
    }

    /** ساعت‌های بیرون بازه کاری پیشنهاد نمی‌شوند */
    public function test_slots_respect_working_hours(): void
    {
        $data = $this->seedBase();
        $slots = $this->availability->slotsFor($data['saturday'], 30);

        $starts = array_column($slots['slots'], 'start');
        $this->assertNotContains('08:30', $starts);
        $this->assertNotContains('17:00', $starts); // جلسه ۳۰ دقیقه‌ای از ۱۷:۰۰ در بازه ۹–۱۷ جا نمی‌شود
        $this->assertContains('16:30', $starts);
    }

    /** رعایت تعطیلات و مسدودسازی کل روز */
    public function test_blocked_day(): void
    {
        $data = $this->seedBase();
        ConsultationBlockedSlot::create(['kind' => 'holiday', 'date' => $data['saturday']->toDateString(), 'reason' => 'تعطیل رسمی']);

        $slots = $this->availability->slotsFor($data['saturday'], 30);
        $this->assertTrue($slots['closed']);
        $this->assertStringContainsString('تعطیل', $slots['reason']);
    }

    /** مسدودسازی ساعتی — آن بازه مخفی و بقیه آزاد */
    public function test_partial_time_block(): void
    {
        $data = $this->seedBase();
        ConsultationBlockedSlot::create(['kind' => 'block', 'date' => $data['saturday']->toDateString(), 'start_time' => '09:00', 'end_time' => '10:00', 'reason' => 'جلسه داخلی']);

        $slots = $this->availability->slotsFor($data['saturday'], 30);
        $starts = array_column($slots['slots'], 'start');

        $this->assertNotContains('09:00', $starts);
        $this->assertNotContains('09:30', $starts);
        $this->assertContains('10:00', $starts);
        $this->assertFalse($slots['closed']);
    }

    /** سناریو ۱۱: ساعت رزروشده در فهرست ساعت‌های آزاد نیست */
    public function test_booked_slot_hidden(): void
    {
        $data = $this->seedBase();
        $start = $data['saturday']->copy()->setTime(10, 0);

        ConsultationReservation::create([
            'reservation_number' => 'CR-TEST-001', 'first_name' => 'علی', 'last_name' => 'کریمی', 'mobile' => '09121110000',
            'meeting_type_id' => $data['phone']->id, 'duration_minutes' => 30,
            'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(30),
            'amount_total' => 0, 'status' => ConsultationReservation::STATUS_CONFIRMED,
        ]);

        $slots = $this->availability->slotsFor($data['saturday'], 30);
        $starts = array_column($slots['slots'], 'start');
        $this->assertNotContains('10:00', $starts);
        // اسلات 09:30–10:00 دقیقاً قبل از جلسه است و بدون فاصله (buffer=0) مجاز است
        $this->assertContains('09:30', $starts);
    }

    /** ظرفیت هم‌زمان بیشتر از یک — ساعت رزروشده با ظرفیت باقی‌مانده نشان داده می‌شود */
    public function test_capacity_multiple(): void
    {
        $data = $this->seedBase();
        $start = $data['saturday']->copy()->setTime(10, 0);

        ConsultationWorkingHour::query()->update(['capacity' => 2]);

        ConsultationReservation::create([
            'reservation_number' => 'CR-TEST-002', 'first_name' => 'رزرو', 'last_name' => 'اول', 'mobile' => '09121110001',
            'meeting_type_id' => $data['phone']->id, 'duration_minutes' => 30,
            'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(30),
            'amount_total' => 0, 'status' => ConsultationReservation::STATUS_CONFIRMED,
        ]);

        $slots = $this->availability->slotsFor($data['saturday'], 30);
        $slot = collect($slots['slots'])->firstWhere('start', '10:00');

        $this->assertNotNull($slot);
        $this->assertEquals(1, $slot['remaining']);
    }

    /** رزرو موقتیِ معتبر (در مهلت) زمان را اشغال می‌کند؛ منقضی آزاد می‌کند — سناریو ۱۵ */
    public function test_pending_occupies_and_expired_frees(): void
    {
        $data = $this->seedBase();
        $start = $data['saturday']->copy()->setTime(10, 0);

        $pending = ConsultationReservation::create([
            'reservation_number' => 'CR-TEST-003', 'first_name' => 'رزرو', 'last_name' => 'موقت', 'mobile' => '09121110002',
            'meeting_type_id' => $data['phone']->id, 'duration_minutes' => 30,
            'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(30),
            'amount_total' => 1000000, 'status' => ConsultationReservation::STATUS_PENDING_PAYMENT,
            'payment_deadline_at' => now()->addMinutes(10),
        ]);

        $starts = array_column($this->availability->slotsFor($data['saturday'], 30)['slots'], 'start');
        $this->assertNotContains('10:00', $starts);

        // انقضا → زمان آزاد
        $pending->update(['payment_deadline_at' => now()->subMinute()]);
        app(ConsultationReservationService::class)->expirePending();
        $pending->refresh();
        $this->assertEquals(ConsultationReservation::STATUS_EXPIRED, $pending->status);

        $starts = array_column($this->availability->slotsFor($data['saturday'], 30)['slots'], 'start');
        $this->assertContains('10:00', $starts);
    }

    /** رزرو در گذشته و بیرون افق مجاز نیست */
    public function test_past_and_beyond_horizon_rejected(): void
    {
        $data = $this->seedBase();
        $past = now()->subDay()->startOfDay()->setTime(10, 0);
        $this->assertFalse($this->availability->isRangeAvailable($past, 30));

        $beyond = now()->addDays(60)->startOfDay();
        if ($beyond->dayOfWeek === Carbon::SATURDAY || true) {
            // فرقی با روز هفته ندارد — بیرون افق (۳۰ روز) است
            $this->assertFalse($this->availability->isRangeAvailable($beyond, 30));
        }
    }

    /** رزرو خارج از ساعت کاری رد می‌شود */
    public function test_outside_working_hours_rejected(): void
    {
        $data = $this->seedBase();
        $early = $data['saturday']->copy()->setTime(7, 0);
        $this->assertFalse($this->availability->isRangeAvailable($early, 30));
    }

    /** روز بدون ساعت کاری بسته است و نشانگر بررسی ساعت همیشه روی صفحه نمی‌ماند */
    public function test_closed_day_stops_slot_search_and_loader_is_not_forced_visible(): void
    {
        $data = $this->seedBase();
        $friday = $data['saturday']->copy()->next(Carbon::FRIDAY)->toDateString();

        $slots = $this->availability->slotsFor(Carbon::parse($friday), 30);
        $this->assertTrue($slots['closed']);
        $this->assertSame([], $slots['slots']);

        Livewire::test(ConsultationBooking::class)
            ->set('durationId', $data['d30']->id)
            ->set('step', 5)
            ->call('selectDate', $friday)
            ->assertSet('dayClosed', true)
            ->assertSet('slots', [])
            ->assertSee('جلسه‌ای برگزار نمی‌شود');

        $this->get(route('consultation.booking'))
            ->assertOk()
            ->assertDontSee('display:grid !important', false)
            ->assertSee('.kpa-cb .wire-loading { place-items:center;', false);
    }
}
