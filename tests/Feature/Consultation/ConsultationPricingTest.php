<?php

namespace Tests\Feature\Consultation;

use Packages\Consultation\Models\ConsultationPricingRule;
use Packages\Consultation\Services\ConsultationPricingEngine;
use Illuminate\Validation\ValidationException;

/**
 * سناریوهای ۵، ۶، ۷، ۸ مأموریت — همه مدل‌های قیمت‌گذاری + اولویت + snapshot
 */
class ConsultationPricingTest extends ConsultationTestCase
{
    private ConsultationPricingEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = app(ConsultationPricingEngine::class);
    }

    /** سناریو ۵: مدل ۱ — قیمت بر اساس مدت */
    public function test_duration_pricing(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();

        ConsultationPricingRule::create(['title' => 'تlf ۱۵', 'rule_type' => 'duration', 'match_duration_id' => $data['d15']->id, 'amount' => 2000000, 'amount_type' => 'fixed', 'is_active' => true]);
        ConsultationPricingRule::create(['title' => 'تlf ۳۰', 'rule_type' => 'duration', 'match_duration_id' => $data['d30']->id, 'amount' => 3500000, 'amount_type' => 'fixed', 'is_active' => true]);

        $q15 = $this->engine->quote([$data['topicA']], $data['phone'], 15);
        $q30 = $this->engine->quote([$data['topicA']], $data['phone'], 30);

        $this->assertEquals(2000000, $q15['total']);
        $this->assertEquals(3500000, $q30['total']);
        $this->assertStringContainsString('تlf ۳۰', $q30['base_rule']);
    }

    /** سناریو ۶: مدل ۲ — قیمت بر اساس نوع برگزاری */
    public function test_meeting_type_pricing(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();

        ConsultationPricingRule::create(['title' => 'تlf حضوری', 'rule_type' => 'meeting_type', 'match_meeting_type_id' => $data['inPerson']->id, 'amount' => 6000000, 'amount_type' => 'fixed', 'is_active' => true]);

        $q = $this->engine->quote([$data['topicC']], $data['inPerson'], 30);
        $this->assertEquals(6000000, $q['total']);
    }

    /** سناریو ۷: مدل ۳ — قیمت بر اساس موضوع (بیشترین قیمت بین موضوعات انتخابی) */
    public function test_topic_pricing(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();

        $q = $this->engine->quote([$data['topicA'], $data['topicB']], $data['phone'], 30);
        $this->assertEquals(4000000, $q['total']); // topicB گران‌تر = پایه
    }

    /** سناریو ۸: مدل ۴ — قیمت ترکیبی (مدت + نوع) بر قیمت‌های تک‌عاملی اولویت دارد */
    public function test_combo_duration_type_beats_single_factors(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();

        ConsultationPricingRule::create(['title' => 'تlf ۳۰ دقیقه', 'rule_type' => 'duration', 'match_duration_id' => $data['d30']->id, 'amount' => 3500000, 'is_active' => true]);
        ConsultationPricingRule::create(['title' => 'تlf تلفنی', 'rule_type' => 'meeting_type', 'match_meeting_type_id' => $data['phone']->id, 'amount' => 3000000, 'is_active' => true]);
        ConsultationPricingRule::create(['title' => 'ترکیبی تلفنی۳۰', 'rule_type' => 'combo', 'match_duration_id' => $data['d30']->id, 'match_meeting_type_id' => $data['phone']->id, 'amount' => 3800000, 'is_active' => true]);

        $q = $this->engine->quote([$data['topicC']], $data['phone'], 30);
        $this->assertEquals(3800000, $q['total']);
        $this->assertStringContainsString('ترکیبی', $q['base_rule']);
    }

    /** مدل ۵: هزینه اضافه موضوعات (از دوم به بعد) */
    public function test_multi_topic_surcharges(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();

        ConsultationPricingRule::create(['title' => 'شارژ الف', 'rule_type' => 'topic_surcharge', 'match_topic_id' => $data['topicA']->id, 'amount' => 1500000, 'is_active' => true]);
        ConsultationPricingRule::create(['title' => 'شارژ ب', 'rule_type' => 'topic_surcharge', 'match_topic_id' => $data['topicB']->id, 'amount' => 1000000, 'is_active' => true]);

        // موضوع اول (topicA) شارژ ندارد؛ موضوع دوم (topicB) ۱٬۰۰۰٬۰۰۰ اضافه
        $q = $this->engine->quote([$data['topicA'], $data['topicB']], $data['phone'], 30);
        $this->assertEquals(4000000, $q['base']);
        $this->assertEquals(1000000, array_sum(array_column($q['surcharges'], 'amount')));
        $this->assertEquals(5000000, $q['total']);
    }

    /** مدل ۶: قیمت اختصاصی ترکیب مشخص (دو موضوع + نوع + مدت) */
    public function test_exact_combo_with_topics(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();

        ConsultationPricingRule::create([
            'title' => 'بسته اختصاصی',
            'rule_type' => 'combo',
            'match_topics' => [$data['topicA']->id, $data['topicB']->id],
            'match_meeting_type_id' => $data['online']->id,
            'match_duration_id' => $data['d60']->id,
            'amount' => 9000000,
            'is_active' => true,
        ]);

        // ترکیب دقیق → قیمت اختصاصی
        $q = $this->engine->quote([$data['topicA'], $data['topicB']], $data['online'], 60);
        $this->assertEquals(9000000, $q['total']);

        // ترکیب ناقص → قانون اختصاصی اعمال نمی‌شود (fallback به base_price موضوع)
        $q2 = $this->engine->quote([$data['topicA']], $data['online'], 60);
        $this->assertEquals(3000000, $q2['total']);
    }

    /** تخفیف درصدی و ثابت */
    public function test_discount_rules(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();

        ConsultationPricingRule::create(['title' => 'تخفیف ۱۰٪', 'rule_type' => 'discount', 'match_meeting_type_id' => $data['online']->id, 'amount' => 10, 'amount_type' => 'percent', 'is_active' => true]);

        $q = $this->engine->quote([$data['topicA']], $data['online'], 30);
        $this->assertEquals(2700000, $q['total']);
    }

    /** تعرفه موقت با تاریخ شروع/پایان */
    public function test_temporary_tariff_window(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();

        ConsultationPricingRule::create(['title' => 'تخفیف نوروز', 'rule_type' => 'discount', 'amount' => 500000, 'amount_type' => 'fixed', 'is_active' => true,
            'effective_from' => now()->addDays(1), 'effective_to' => now()->addDays(30)]);

        // الان خارج از بازه → بدون تخفیف
        $qNow = $this->engine->quote([$data['topicA']], $data['phone'], 30);
        $this->assertEquals(3000000, $qNow['total']);

        // داخل بازه → تخفیف اعمال
        $qFuture = $this->engine->quote([$data['topicA']], $data['phone'], 30, now()->addDays(5));
        $this->assertEquals(2500000, $qFuture['total']);
    }

    /** قوانین غیرفعال نادیده گرفته می‌شوند */
    public function test_inactive_rules_ignored(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();

        ConsultationPricingRule::create(['title' => 'قانون غیرفعال', 'rule_type' => 'duration', 'match_duration_id' => $data['d30']->id, 'amount' => 999000, 'is_active' => false]);

        $this->expectException(\RuntimeException::class);
        $this->engine->quote([$data['topicC']], $data['phone'], 30);
    }

    /** نبود قانون و نبود قیمت پیش‌فرض → خطای پیکربندی شفاف (نه قیمت تصادفی) */
    public function test_missing_configuration_clear_error(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();

        try {
            $this->engine->quote([$data['topicC']], $data['phone'], 30);
            $this->fail('باید خطای پیکربندی داده می‌شد.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('قیمت‌گذاری پیکربندی نشده', $e->getMessage());
        }
    }

    /** قیمت پیش‌فرض تنظیمات به‌عنوان fallback */
    public function test_default_price_fallback(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();
        \Packages\Settings\Helpers\SettingsHelper::set('consultation_default_price', 2500000, 'integer');

        $q = $this->engine->quote([$data['topicC']], $data['phone'], 30);
        $this->assertEquals(2500000, $q['total']);

        \Packages\Settings\Helpers\SettingsHelper::set('consultation_default_price', null);
    }

    /** تغییر تعرفه بعدی، snapshot رزرو قدیمی را تغییر نمی‌دهد — سناریو ۹ */
    public function test_pricing_snapshot_stability(): void
    {
        $data = $this->seedBase();
        $this->clearPricingRules();

        ConsultationPricingRule::create(['title' => 'تlf ۳۰', 'rule_type' => 'duration', 'match_duration_id' => $data['d30']->id, 'amount' => 3500000, 'is_active' => true]);

        // رزرو با قیمت فعلی
        $reservation = app(\Packages\Consultation\Services\ConsultationReservationService::class)->createFromBooking([
            'first_name' => 'علی', 'last_name' => 'کریمی', 'mobile' => '09121110000',
            'topic_ids' => [$data['topicC']->id],
            'meeting_type_key' => 'phone',
            'duration_minutes' => 30,
            'starts_at' => $data['saturday']->format('Y-m-d H:i:s'),
        ]);
        $this->assertEquals(3500000, $reservation->amount_total);

        // تغییر تعرفه
        ConsultationPricingRule::query()->update(['amount' => 9999999]);

        // snapshot رزرو دست‌نخورده است
        $reservation->refresh();
        $this->assertEquals(3500000, $reservation->amount_total);
        $this->assertEquals(3500000, $reservation->pricing_snapshot['base']);
    }
}
