<?php

namespace Packages\Account\Http\Livewire;

use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Models\ConsultationMeetingType;
use App\Services\Account\AccountService;
use Livewire\Attributes\Title;
use Livewire\Component;

class ConsultationDetail extends AccountPage
{
    public ConsultationReservation $reservation;

    public function mount(ConsultationReservation $reservation): void
    {
        // ضد IDOR — رزرو دیگران 404 می‌شود
        abort_unless(app(AccountService::class)->findReservationFor(auth()->user(), $reservation), 404);

        $this->reservation = $reservation->load(['topics', 'meetingType', 'order', 'statusHistories', 'consultant']);
    }

    #[Title('جزئیات جلسه مشاوره | پنل کاربری')]
    public function render()
    {
        return view('livewire.account.consultation-detail', [
            'meetingType' => $this->reservation->meetingType,
            'cancellationPolicy' => \Packages\Consultation\Services\ConsultationSettings::cancellationPolicy(),
            'reschedulePolicy' => \Packages\Consultation\Services\ConsultationSettings::reschedulePolicy(),
            'onlineNote' => \Packages\Consultation\Services\ConsultationSettings::onlineMeetingNote(),
            'address' => $this->reservation->meetingType?->setting('address') ?: \Packages\Consultation\Services\ConsultationSettings::address(),
        ]);
    }
}
