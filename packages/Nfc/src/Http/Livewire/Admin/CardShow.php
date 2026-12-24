<?php

namespace Packages\Nfc\Http\Livewire\Admin;

use Livewire\Component;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcCardEvent;
use Packages\Nfc\Models\NfcPayment;

class CardShow extends Component
{
    public NfcCard $card;

    public string $from = '';

    public string $to = '';

    public function mount(NfcCard $card): void
    {
        $this->card = $card->load(['design', 'actions']);
        $this->from = now()->subDays(30)->toDateString();
        $this->to = now()->toDateString();
    }

    public function render()
    {
        $from = $this->from ?: now()->subDays(30)->toDateString();
        $to = $this->to ?: now()->toDateString();

        $events = NfcCardEvent::query()
            ->where('nfc_card_id', $this->card->id)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->selectRaw('event_type, count(*) as total')
            ->groupBy('event_type')
            ->pluck('total', 'event_type');

        $payments = NfcPayment::query()
            ->where('nfc_card_id', $this->card->id)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to);

        $success = (clone $payments)->where('status', NfcPayment::STATUS_SUCCESS);

        $series = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i)->toDateString();
            $series[] = [
                'label' => fa_date($day),
                'amount' => (int) NfcPayment::query()
                    ->where('nfc_card_id', $this->card->id)
                    ->where('status', NfcPayment::STATUS_SUCCESS)
                    ->whereDate('paid_at', $day)
                    ->sum('amount'),
            ];
        }

        return view('livewire.admin.nfc.card-show', [
            'visits' => $this->card->visits()->whereDate('visited_at', '>=', $from)->whereDate('visited_at', '<=', $to)->count(),
            'events' => $events,
            'paymentStarts' => (int) ($events['payment_start'] ?? 0),
            'successCount' => (clone $success)->count(),
            'successSum' => (int) (clone $success)->sum('amount'),
            'lastPayment' => (clone $success)->latest('paid_at')->first(),
            'transactions' => (clone $payments)->latest()->limit(20)->get(),
            'series' => $series,
        ])->layout('admin.layouts.master');
    }
}
