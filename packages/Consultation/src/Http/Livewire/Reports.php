<?php

namespace Packages\Consultation\Http\Livewire;

use App\Helpers\FormatHelper;
use Packages\Consultation\Models\ConsultationMeetingType;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Models\ConsultationReservationTopic;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Morilog\Jalali\Jalalian;

class Reports extends Component
{
    public int $months = 6;

    public function render()
    {
        $paidReservations = function ($from, $to) {
            return ConsultationReservation::query()
                ->whereNotIn('status', [ConsultationReservation::STATUS_PENDING_PAYMENT, ConsultationReservation::STATUS_EXPIRED])
                ->whereBetween('starts_at', [$from, $to]);
        };

        // روند ماهانه
        $monthlyRows = [];
        $steps = FormatHelper::jalaliMonthSteps($this->months);
        foreach ($steps as $step) {
            $rows = $paidReservations($step['start'], $step['end']);
            $monthlyRows[] = [
                'label' => $step['label'],
                'count' => (clone $rows)->count(),
                'completed' => (clone $rows)->where('status', ConsultationReservation::STATUS_COMPLETED)->count(),
                'cancelled' => (clone $rows)->where('status', ConsultationReservation::STATUS_CANCELLED)->count(),
                'revenue' => (int) (clone $rows)->whereIn('status', [ConsultationReservation::STATUS_CONFIRMED, ConsultationReservation::STATUS_COMPLETED, ConsultationReservation::STATUS_IN_PROGRESS])->sum('amount_total'),
            ];
        }

        // موضوعات پرطرفدار
        $popularTopics = ConsultationReservationTopic::query()
            ->select('title_snapshot', DB::raw('COUNT(*) as total'))
            ->groupBy('title_snapshot')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        // انواع برگزاری
        $typeRows = ConsultationReservation::query()
            ->select('consultation_meeting_types.title', DB::raw('COUNT(*) as total'), DB::raw('COALESCE(SUM(consultation_reservations.amount_total), 0) as revenue'))
            ->join('consultation_meeting_types', 'consultation_meeting_types.id', '=', 'consultation_reservations.meeting_type_id')
            ->whereNotIn('consultation_reservations.status', [ConsultationReservation::STATUS_PENDING_PAYMENT, ConsultationReservation::STATUS_EXPIRED])
            ->groupBy('consultation_meeting_types.title')
            ->orderByDesc('total')
            ->get();

        $totalRevenue = collect($monthlyRows)->sum('revenue');
        $totalCount = collect($monthlyRows)->sum('count');

        return view('livewire.admin.consultation.reports', [
            'monthlyRows' => $monthlyRows,
            'popularTopics' => $popularTopics,
            'typeRows' => $typeRows,
            'totalRevenue' => $totalRevenue,
            'totalCount' => $totalCount,
        ])->layout('admin.layouts.master');
    }
}
