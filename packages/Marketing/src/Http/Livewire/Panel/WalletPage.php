<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use Packages\Marketing\Services\MarketerDashboardService;
use App\Services\Wallet\WalletService;
use Livewire\Attributes\Title;

#[Title('کیف پول | پنل بازاریاب')]
class WalletPage extends MarketerPage
{
    public function render(WalletService $wallets, MarketerDashboardService $dashboard)
    {
        $user = auth()->user();
        $wallet = $wallets->getOrCreateFor($user);
        $stats = $dashboard->forMarketer($user);

        return view('livewire.marketer.wallet-page', [
            'wallet' => $wallet,
            'available' => $stats['wallet_available'] ?? $wallets->availableBalance($user),
            'commissionCredited' => $stats['commission_credited'] ?? '0',
        ]);
    }
}