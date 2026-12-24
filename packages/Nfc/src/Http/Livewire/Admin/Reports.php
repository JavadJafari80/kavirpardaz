<?php

namespace Packages\Nfc\Http\Livewire\Admin;

use Livewire\Component;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcPayment;

class Reports extends Component
{
    public function render()
    {
        $cards = NfcCard::query()
            ->withCount(['payments as success_count' => fn ($q) => $q->where('status', NfcPayment::STATUS_SUCCESS)])
            ->withSum(['payments as success_sum' => fn ($q) => $q->where('status', NfcPayment::STATUS_SUCCESS)], 'amount')
            ->orderByDesc('visits_count')
            ->get();

        return view('livewire.admin.nfc.reports', ['cards' => $cards])
            ->layout('admin.layouts.master');
    }
}
