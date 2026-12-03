<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use App\Services\Wallet\WalletService;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Title('تراکنش‌ها | پنل بازاریاب')]
class TransactionsPage extends MarketerPage
{
    #[Url]
    public string $type = '';

    #[Url]
    public string $q = '';

    public function render(WalletService $wallets)
    {
        return view('livewire.marketer.transactions-page', [
            'wallet' => $wallets->getOrCreateFor(auth()->user()),
            'filters' => [
                'search' => $this->q,
                'type' => $this->type,
            ],
        ]);
    }
}
