<?php

namespace Packages\Nfc\Http\Livewire\Account;

use Livewire\Component;
use Packages\Account\Http\Livewire\AccountPage;
use Packages\Nfc\Models\NfcCard;

class CardList extends AccountPage
{
    public function render()
    {
        $cards = NfcCard::query()
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        return view('livewire.account.nfc.card-list', ['cards' => $cards]);
    }
}
