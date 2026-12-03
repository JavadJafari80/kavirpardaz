<?php

namespace Tests\Feature\Consultation;

use Packages\Consultation\Models\ConsultationConsultant;
use Packages\Consultation\Models\ConsultationDuration;
use Packages\Consultation\Models\ConsultationMeetingType;
use Packages\Consultation\Models\ConsultationPricingRule;
use Packages\Consultation\Models\ConsultationTopic;
use Packages\Consultation\Models\ConsultationWorkingHour;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationTestCase extends TestCase
{
    use RefreshDatabase;

    protected function seedBase(): array
    {
        // مدت‌ها (idempotent — seedBase ممکن است چندبار فراخوانی شود)
        $d15 = ConsultationDuration::firstOrCreate(['minutes' => 15], ['title' => '۱۵ دقیقه', 'is_active' => true, 'sort_order' => 1]);
        $d30 = ConsultationDuration::firstOrCreate(['minutes' => 30], ['title' => '۳۰ دقیقه', 'is_active' => true, 'sort_order' => 2]);
        $d60 = ConsultationDuration::firstOrCreate(['minutes' => 60], ['title' => '۶۰ دقیقه', 'is_active' => true, 'sort_order' => 3]);

        // انواع برگزاری
        $phone = ConsultationMeetingType::firstOrCreate(['key' => 'phone'], ['title' => 'تلفنی', 'is_active' => true, 'sort_order' => 1, 'settings' => ['call_direction' => 'consultant']]);
        $online = ConsultationMeetingType::firstOrCreate(['key' => 'online'], ['title' => 'آنلاین', 'is_active' => true, 'sort_order' => 2, 'settings' => []]);
        $inPerson = ConsultationMeetingType::firstOrCreate(['key' => 'in_person'], ['title' => 'حضوری', 'is_active' => true, 'sort_order' => 3, 'settings' => []]);

        // موضوعات
        $topicA = ConsultationTopic::firstOrCreate(['title' => 'موضوع الف'], ['icon' => 'fas fa-comments', 'base_price' => 3000000, 'is_active' => true, 'sort_order' => 1]);
        $topicB = ConsultationTopic::firstOrCreate(['title' => 'موضوع ب'], ['icon' => 'fas fa-comments', 'base_price' => 4000000, 'is_active' => true, 'sort_order' => 2]);
        $topicC = ConsultationTopic::firstOrCreate(['title' => 'موضوع ج'], ['icon' => 'fas fa-comments', 'base_price' => null, 'is_active' => true, 'sort_order' => 3]);

        // بازه کاری شنبه‌ها (Carbon dayOfWeek 6) ۹ تا ۱۷ بدون استراحت
        $hours = ConsultationWorkingHour::firstOrCreate(
            ['day_of_week' => 6, 'start_time' => '09:00'],
            ['end_time' => '17:00', 'capacity' => 1, 'buffer_minutes' => 0, 'is_active' => true]
        );

        ConsultationConsultant::firstOrCreate(['name' => 'مشاور آزمایشی'], ['is_active' => true]);

        // زمان رزرو: شنبه آینده ساعت ۱۰
        $saturday = Carbon::parse('next saturday')->startOfDay()->setTime(10, 0);

        return compact('d15', 'd30', 'd60', 'phone', 'online', 'inPerson', 'topicA', 'topicB', 'topicC', 'hours', 'saturday');
    }

    protected function clearPricingRules(): void
    {
        ConsultationPricingRule::query()->delete();
    }
}
