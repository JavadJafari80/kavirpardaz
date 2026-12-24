<?php

namespace Packages\Nfc\Http\Livewire\Admin;

use App\Helpers\FormatHelper;
use Livewire\Component;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcCardVisit;
use Packages\Nfc\Models\NfcNotification;
use Packages\Nfc\Models\NfcPayment;

class Dashboard extends Component
{
    public function render()
    {
        $paid = NfcPayment::query()->where('status', NfcPayment::STATUS_SUCCESS);

        $series = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $series[] = [
                'label' => fa_date($day),
                'amount' => (int) NfcPayment::query()
                    ->where('status', NfcPayment::STATUS_SUCCESS)
                    ->whereDate('paid_at', $day->toDateString())
                    ->sum('amount'),
            ];
        }

        return view('livewire.admin.nfc.dashboard', [
            'cardsTotal' => NfcCard::query()->count(),
            'cardsActive' => NfcCard::query()->where('is_active', true)->count(),
            'cardsInactive' => NfcCard::query()->where('is_active', false)->count(),
            'visitsTotal' => (int) NfcCard::query()->sum('visits_count'),
            'visitsToday' => NfcCardVisit::query()->whereDate('visited_at', today())->count(),
            'paymentsTotal' => NfcPayment::query()->count(),
            'paymentsSuccess' => (clone $paid)->count(),
            'paymentsFailed' => NfcPayment::query()->whereIn('status', [NfcPayment::STATUS_FAILED, NfcPayment::STATUS_CANCELLED])->count(),
            'paymentsPending' => NfcPayment::query()->whereIn('status', [NfcPayment::STATUS_PENDING, NfcPayment::STATUS_AWAITING, NfcPayment::STATUS_GATEWAY_ERROR])->count(),
            'paidSum' => (int) (clone $paid)->sum('amount'),
            'paidToday' => (int) NfcPayment::query()->where('status', NfcPayment::STATUS_SUCCESS)->whereDate('paid_at', today())->sum('amount'),
            'paidMonth' => (int) NfcPayment::query()->where('status', NfcPayment::STATUS_SUCCESS)->where('paid_at', '>=', FormatHelper::jalaliMonthStart())->sum('amount'),
            'smsFailed' => NfcNotification::query()->where('status', NfcNotification::STATUS_FAILED)->count(),
            'series' => $series,
            'recent' => NfcPayment::query()->latest()->limit(8)->get(),
        ])->layout('admin.layouts.master');
    }
}
