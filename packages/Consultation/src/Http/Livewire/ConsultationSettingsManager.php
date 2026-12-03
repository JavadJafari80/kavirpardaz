<?php

namespace Packages\Consultation\Http\Livewire;

use App\Services\ActivityLogger;
use Packages\Consultation\Services\ConsultationSettings;
use Livewire\Attributes\Layout;
use Livewire\Component;

class ConsultationSettingsManager extends Component
{
    public int $payment_deadline_minutes = 10;

    public int $slot_minutes = 30;

    public int $min_topics = 1;

    public int $max_topics = 3;

    public $default_price = '';

    public int $buffer_minutes = 0;

    public int $min_lead_hours = 2;

    public int $booking_horizon_days = 30;

    public int $max_active_per_mobile = 2;

    public string $cancellation_policy = '';

    public string $reschedule_policy = '';

    public string $online_meeting_note = '';

    public string $address = '';

    public string $phone_call_by = 'consultant';

    public bool $sms_enabled = false;

    public function mount(): void
    {
        $this->payment_deadline_minutes = ConsultationSettings::paymentDeadlineMinutes();
        $this->slot_minutes = ConsultationSettings::slotMinutes();
        $this->min_topics = ConsultationSettings::minTopics();
        $this->max_topics = ConsultationSettings::maxTopics();
        $this->default_price = ConsultationSettings::defaultPrice() ?? '';
        $this->buffer_minutes = ConsultationSettings::bufferMinutes();
        $this->min_lead_hours = ConsultationSettings::minLeadHours();
        $this->booking_horizon_days = ConsultationSettings::bookingHorizonDays();
        $this->max_active_per_mobile = ConsultationSettings::maxActivePerMobile();
        $this->cancellation_policy = ConsultationSettings::cancellationPolicy();
        $this->reschedule_policy = ConsultationSettings::reschedulePolicy();
        $this->online_meeting_note = ConsultationSettings::onlineMeetingNote();
        $this->address = ConsultationSettings::address();
        $this->phone_call_by = ConsultationSettings::phoneCallBy();
        $this->sms_enabled = ConsultationSettings::smsEnabled();
    }

    public function save(): void
    {
        $this->validate([
            'payment_deadline_minutes' => 'integer|min:5|max:120',
            'slot_minutes' => 'integer|min:5|max:120',
            'min_topics' => 'integer|min:1|max:10',
            'max_topics' => 'integer|min:1|max:10|gte:min_topics',
            'default_price' => 'nullable|integer|min:0',
            'buffer_minutes' => 'integer|min:0|max:120',
            'min_lead_hours' => 'integer|min:0|max:72',
            'booking_horizon_days' => 'integer|min:1|max:365',
            'max_active_per_mobile' => 'integer|min:1|max:10',
            'phone_call_by' => 'in:consultant,customer',
        ], [
            'max_topics.gte' => 'حداکثر موضوع باید بزرگ‌تر یا مساوی حداقل باشد.',
        ]);

        ConsultationSettings::set('consultation_payment_deadline_minutes', $this->payment_deadline_minutes, 'integer');
        ConsultationSettings::set('consultation_slot_minutes', $this->slot_minutes, 'integer');
        ConsultationSettings::set('consultation_min_topics', $this->min_topics, 'integer');
        ConsultationSettings::set('consultation_max_topics', $this->max_topics, 'integer');
        ConsultationSettings::set('consultation_default_price', $this->default_price !== '' ? (int) $this->default_price : null, $this->default_price !== '' ? 'integer' : 'string');
        ConsultationSettings::set('consultation_buffer_minutes', $this->buffer_minutes, 'integer');
        ConsultationSettings::set('consultation_min_lead_hours', $this->min_lead_hours, 'integer');
        ConsultationSettings::set('consultation_booking_horizon_days', $this->booking_horizon_days, 'integer');
        ConsultationSettings::set('consultation_max_active_per_mobile', $this->max_active_per_mobile, 'integer');
        ConsultationSettings::set('consultation_cancellation_policy', $this->cancellation_policy);
        ConsultationSettings::set('consultation_reschedule_policy', $this->reschedule_policy);
        ConsultationSettings::set('consultation_online_meeting_note', $this->online_meeting_note);
        ConsultationSettings::set('consultation_address', $this->address);
        ConsultationSettings::set('consultation_phone_call_by', $this->phone_call_by);
        ConsultationSettings::set('consultation_sms_enabled', $this->sms_enabled, 'boolean');

        ActivityLogger::log('update', 'بروزرسانی تنظیمات ماژول مشاوره', 'consultation');
        session()->flash('success', 'تنظیمات مشاوره ذخیره شد.');
    }

    public function render()
    {
        return view('livewire.admin.consultation.consultation-settings-manager')->layout('admin.layouts.master');
    }
}
