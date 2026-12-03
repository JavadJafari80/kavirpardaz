<?php

namespace Packages\Consultation\Http\Livewire;

use Packages\Consultation\Models\ConsultationMeetingType;
use Packages\Consultation\Models\ConsultationReservation;
use App\Services\ActivityLogger;
use Packages\Consultation\Services\ConsultationReservationService;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use Livewire\Component;

class ReservationList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $typeFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function cancelReservation(int $id): void
    {
        try {
            $reservation = ConsultationReservation::findOrFail($id);
            app(ConsultationReservationService::class)->transition(
                $reservation,
                ConsultationReservation::STATUS_CANCELLED,
                auth()->user(),
                'لغو از پنل مدیریت'
            );
            ActivityLogger::log('update', 'لغو رزرو مشاوره '.$reservation->reservation_number, 'consultation');
            session()->flash('success', 'رزرو لغو شد.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            session()->flash('error', $e->errors()['status'][0] ?? 'لغو رزرو ممکن نیست.');
        }
    }

    public function markNoShow(int $id): void
    {
        try {
            $reservation = ConsultationReservation::findOrFail($id);
            app(ConsultationReservationService::class)->transition(
                $reservation,
                ConsultationReservation::STATUS_NO_SHOW,
                auth()->user(),
                'عدم حضور مشتری'
            );
            session()->flash('success', 'وضعیت عدم حضور ثبت شد.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            session()->flash('error', $e->errors()['status'][0] ?? 'ثبت وضعیت ممکن نیست.');
        }
    }

    public function render()
    {
        $query = ConsultationReservation::query()
            ->with(['meetingType', 'topics', 'order']);

        if ($this->search !== '') {
            $term = $this->search;
            $query->where(function ($q) use ($term) {
                $q->where('reservation_number', 'like', "%{$term}%")
                    ->orWhere('mobile', 'like', "%{$term}%")
                    ->orWhere('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%");
            });
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->typeFilter !== '') {
            $query->where('meeting_type_id', $this->typeFilter);
        }

        if ($this->dateFrom !== '') {
            $query->whereDate('starts_at', '>=', $this->dateFrom);
        }

        if ($this->dateTo !== '') {
            $query->whereDate('starts_at', '<=', $this->dateTo);
        }

        return view('livewire.admin.consultation.reservation-list', [
            'reservations' => $query->orderByDesc('starts_at')->paginate(12),
            'statuses' => ConsultationReservation::STATUSES,
            'meetingTypes' => ConsultationMeetingType::orderBy('sort_order')->get(),
        ])->layout('admin.layouts.master');
    }
}
