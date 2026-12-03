<?php

namespace Packages\Consultation\Http\Livewire;

use Packages\Consultation\Models\ConsultationReservation;
use App\Services\ActivityLogger;
use Packages\Consultation\Services\ConsultationAvailabilityService;
use Packages\Consultation\Services\ConsultationReservationService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

class ReservationDetail extends Component
{
    public ConsultationReservation $reservation;

    public string $new_status = '';

    public string $transition_note = '';

    public string $result_note = '';

    public string $admin_note = '';

    public string $meeting_link = '';

    // تغییر زمان
    public bool $showReschedule = false;

    public ?string $rescheduleDate = null;

    public array $rescheduleSlots = [];

    public ?string $rescheduleSlot = null;

    public function mount(ConsultationReservation $reservation): void
    {
        $this->reservation = $reservation->load(['topics', 'meetingType', 'order', 'statusHistories.user']);
        $this->result_note = (string) $reservation->result_note;
        $this->admin_note = (string) $reservation->admin_note;
        $this->meeting_link = (string) $reservation->meeting_link;
    }

    public function applyStatus(): void
    {
        if ($this->new_status === '') {
            return;
        }

        try {
            app(ConsultationReservationService::class)->transition(
                $this->reservation,
                $this->new_status,
                auth()->user(),
                $this->transition_note ?: null
            );
            ActivityLogger::log('update', 'تغییر وضعیت رزرو '.$this->reservation->reservation_number.' به '.$this->new_status, 'consultation');
            session()->flash('success', 'وضعیت رزرو تغییر کرد.');
            $this->transition_note = '';
            $this->new_status = '';
            $this->reservation->refresh();
        } catch (\Illuminate\Validation\ValidationException $e) {
            session()->flash('error', $e->errors()['status'][0] ?? 'گذار وضعیت مجاز نیست.');
        }
    }

    public function saveNotes(): void
    {
        $this->validate([
            'result_note' => 'nullable|string|max:2000',
            'admin_note' => 'nullable|string|max:2000',
            'meeting_link' => 'nullable|url|max:300',
        ], [
            'meeting_link.url' => 'لینک جلسه باید یک آدرس معتبر باشد.',
        ]);

        $this->reservation->update([
            'result_note' => $this->result_note ?: null,
            'admin_note' => $this->admin_note ?: null,
            'meeting_link' => $this->meeting_link ?: null,
        ]);

        ActivityLogger::log('update', 'به‌روزرسانی یادداشت‌های رزرو '.$this->reservation->reservation_number, 'consultation');
        session()->flash('success', 'یادداشت‌ها ذخیره شد.');
    }

    public function openReschedule(): void
    {
        $this->showReschedule = true;
        $this->rescheduleDate = null;
        $this->rescheduleSlots = [];
        $this->rescheduleSlot = null;
    }

    public function loadRescheduleSlots(): void
    {
        $this->rescheduleSlots = [];
        $this->rescheduleSlot = null;

        if (! $this->rescheduleDate) {
            return;
        }

        $result = app(ConsultationAvailabilityService::class)->slotsFor(Carbon::parse($this->rescheduleDate), $this->reservation->duration_minutes);
        $this->rescheduleSlots = $result['slots'];
    }

    public function applyReschedule(): void
    {
        if (! $this->rescheduleDate || ! $this->rescheduleSlot) {
            session()->flash('error', 'روز و ساعت جدید را انتخاب کنید.');

            return;
        }

        try {
            app(ConsultationReservationService::class)->reschedule(
                $this->reservation,
                Carbon::parse($this->rescheduleDate.' '.$this->rescheduleSlot.':00'),
                auth()->user(),
                'تغییر زمان از پنل'
            );
            ActivityLogger::log('update', 'تغییر زمان رزرو '.$this->reservation->reservation_number, 'consultation');
            session()->flash('success', 'زمان جلسه تغییر کرد.');
            $this->showReschedule = false;
            $this->reservation->refresh();
        } catch (\Illuminate\Validation\ValidationException $e) {
            session()->flash('error', $e->errors()['slot'][0] ?? $e->errors()['status'][0] ?? 'تغییر زمان ممکن نیست.');
        }
    }

    public function render()
    {
        $allowedTargets = \Packages\Consultation\Models\ConsultationReservation::TRANSITIONS[$this->reservation->status] ?? [];

        return view('livewire.admin.consultation.reservation-detail', [
            'allowedTargets' => $allowedTargets,
            'statusLabels' => ConsultationReservation::STATUSES,
        ])->layout('admin.layouts.master');
    }
}
