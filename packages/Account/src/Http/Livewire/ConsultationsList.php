<?php

namespace Packages\Account\Http\Livewire;

use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Models\ConsultationMeetingType;
use App\Services\Account\AccountService;
use Packages\Consultation\Services\ConsultationReservationService;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

class ConsultationsList extends AccountPage
{
    use WithPagination;

    public string $tab = 'upcoming';

    // اتصال رزرو مهمان
    public bool $showClaim = false;

    public string $claim_number = '';

    public function updatingTab(): void
    {
        $this->resetPage();
    }

    public function switchTab(string $tab): void
    {
        $this->tab = in_array($tab, ['upcoming', 'pending', 'completed', 'cancelled'], true) ? $tab : 'upcoming';
        $this->resetPage();
    }

    public function toggleClaim(): void
    {
        $this->showClaim = ! $this->showClaim;
        $this->resetErrorBag('claim');
    }

    public function submitClaim(): void
    {
        $this->resetErrorBag('claim');

        try {
            $reservation = app(AccountService::class)->claimReservation(auth()->user(), $this->claim_number);
            session()->flash('account_success', 'رزرو '.$reservation->reservation_number.' به حساب شما متصل شد.');
            $this->claim_number = '';
            $this->showClaim = false;
        } catch (\Illuminate\Validation\ValidationException $e) {
            foreach ($e->errors() as $messages) {
                $this->addError('claim', $messages[0]);
            }
        }
    }

    /** لغو جلسه — فقط با بررسی سمت سرور و مالکیت */
    public function cancel(int $reservationId): void
    {
        $reservation = ConsultationReservation::find($reservationId);

        if (! $reservation || ! app(AccountService::class)->findReservationFor(auth()->user(), $reservation)) {
            session()->flash('account_error', 'رزرو یافت نشد.');

            return;
        }

        if ($reservation->status !== ConsultationReservation::STATUS_CONFIRMED && $reservation->status !== ConsultationReservation::STATUS_PENDING_PAYMENT) {
            session()->flash('account_error', 'لغو این جلسه در وضعیت فعلی مجاز نیست.');

            return;
        }

        try {
            app(ConsultationReservationService::class)->transition(
                $reservation,
                ConsultationReservation::STATUS_CANCELLED,
                auth()->user(),
                'لغو توسط مشتری از پنل کاربری'
            );
            session()->flash('account_success', 'جلسه شما لغو شد.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            session()->flash('account_error', $e->errors()['status'][0] ?? 'لغو ممکن نیست.');
        }
    }

    #[Title('جلسات مشاوره من | پنل کاربری')]
    public function render()
    {
        $query = app(AccountService::class)->reservationsQueryFor(auth()->user())
            ->with(['topics', 'meetingType', 'order']);

        $tabs = [
            'upcoming' => fn ($q) => $q->where('status', ConsultationReservation::STATUS_CONFIRMED)->where('starts_at', '>=', now()),
            'pending' => fn ($q) => $q->where('status', ConsultationReservation::STATUS_PENDING_PAYMENT),
            'completed' => fn ($q) => $q->whereIn('status', [ConsultationReservation::STATUS_COMPLETED, ConsultationReservation::STATUS_IN_PROGRESS]),
            'cancelled' => fn ($q) => $q->whereIn('status', [ConsultationReservation::STATUS_CANCELLED, ConsultationReservation::STATUS_EXPIRED, ConsultationReservation::STATUS_NO_SHOW, ConsultationReservation::STATUS_REFUNDED]),
        ];

        ($tabs[$this->tab] ?? $tabs['upcoming'])($query);

        return view('livewire.account.consultations-list', [
            'reservations' => $query->orderBy('starts_at')->orderByDesc('starts_at')->paginate(6),
            'meetingTypes' => ConsultationMeetingType::all()->keyBy('id'),
            'cancellationPolicy' => \Packages\Consultation\Services\ConsultationSettings::cancellationPolicy(),
            'reschedulePolicy' => \Packages\Consultation\Services\ConsultationSettings::reschedulePolicy(),
        ]);
    }
}
