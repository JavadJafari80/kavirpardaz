<?php

namespace App\Livewire\Account;

use App\Models\Consultation\ConsultationReservation;
use App\Models\Consultation\ConsultationMeetingType;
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
            'cancellationPolicy' => \App\Services\Consultation\ConsultationSettings::cancellationPolicy(),
            'reschedulePolicy' => \App\Services\Consultation\ConsultationSettings::reschedulePolicy(),
            'onlineNote' => \App\Services\Consultation\ConsultationSettings::onlineMeetingNote(),
            'address' => $this->reservation->meetingType?->setting('address') ?: \App\Services\Consultation\ConsultationSettings::address(),
        ]);
    }
}
