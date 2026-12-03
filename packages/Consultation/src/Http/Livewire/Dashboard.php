<?php

namespace Packages\Consultation\Http\Livewire;

use App\Helpers\FormatHelper;
use Packages\Consultation\Models\ConsultationReservation;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $today = now()->startOfDay();
        $monthStart = now()->startOfMonth();

        $stats = [
            'today' => ConsultationReservation::whereDate('starts_at', $today)->count(),
            'upcoming' => ConsultationReservation::where('status', ConsultationReservation::STATUS_CONFIRMED)
                ->where('starts_at', '>=', now())->count(),
            'completed' => ConsultationReservation::where('status', ConsultationReservation::STATUS_COMPLETED)->count(),
            'cancelled' => ConsultationReservation::where('status', ConsultationReservation::STATUS_CANCELLED)->count(),
            'pending_payment' => ConsultationReservation::where('status', ConsultationReservation::STATUS_PENDING_PAYMENT)->count(),
            'revenue_month' => (int) ConsultationReservation::where('status', '!=', ConsultationReservation::STATUS_PENDING_PAYMENT)
                ->where('paid_at', '>=', $monthStart)
                ->where('paid_at', '<=', now()->endOfMonth())
                ->sum('amount_total'),
        ];

        $upcoming = ConsultationReservation::query()
            ->with(['meetingType', 'topics'])
            ->whereIn('status', [ConsultationReservation::STATUS_CONFIRMED, ConsultationReservation::STATUS_PENDING_PAYMENT])
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(8)
            ->get();

        return view('livewire.admin.consultation.dashboard', [
            'stats' => $stats,
            'upcoming' => $upcoming,
        ])->layout('admin.layouts.master');
    }
}
