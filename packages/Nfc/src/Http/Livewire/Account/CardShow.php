<?php

namespace Packages\Nfc\Http\Livewire\Account;

use Packages\Account\Http\Livewire\AccountPage;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcPayment;

class CardShow extends AccountPage
{
    public NfcCard $card;

    public function mount(NfcCard $card): void
    {
        abort_unless((int) $card->user_id === (int) auth()->id(), 404);
        $this->card = $card;
    }

    public function render()
    {
        return view('livewire.account.nfc.card-show', [
            'card' => $this->card,
            'payments' => NfcPayment::query()->where('nfc_card_id', $this->card->id)->latest()->limit(30)->get(),
            'successSum' => (int) NfcPayment::query()->where('nfc_card_id', $this->card->id)->where('status', NfcPayment::STATUS_SUCCESS)->sum('amount'),
        ]);
    }
}
