<?php

namespace Packages\Account\Http\Livewire;

use App\Helpers\FormatHelper;
use App\Models\WalletTransaction;
use App\Services\Wallet\WalletService;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

#[Title('کیف پول من | پنل کاربری')]
class WalletPage extends AccountPage
{
    use WithPagination;

    #[Url]
    public string $type = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $q = '';

    public function updatingType(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingQ(): void
    {
        $this->resetPage();
    }

    public function render(WalletService $wallets)
    {
        $user = auth()->user();
        $wallet = $wallets->getOrCreateFor($user);

        $query = WalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->when($this->type !== '', fn ($q) => $q->where('type', $this->type))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->q !== '', function ($q) {
                $term = '%'.$this->q.'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('description', 'like', $term)
                        ->orWhere('uuid', 'like', $term)
                        ->orWhere('idempotency_key', 'like', $term);
                });
            })
            ->orderByDesc('id');

        $stats = [
            'deposits' => (string) WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('status', WalletTransaction::STATUS_COMPLETED)
                ->whereIn('type', [WalletTransaction::TYPE_DEPOSIT, WalletTransaction::TYPE_MANUAL_CREDIT, WalletTransaction::TYPE_CONSULTATION_REFUND, WalletTransaction::TYPE_REFUND])
                ->sum('amount'),
            'purchases' => (string) WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('status', WalletTransaction::STATUS_COMPLETED)
                ->whereIn('type', [WalletTransaction::TYPE_PURCHASE, WalletTransaction::TYPE_MANUAL_DEBIT])
                ->sum('amount'),
            'refunds' => (string) WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('status', WalletTransaction::STATUS_COMPLETED)
                ->whereIn('type', [WalletTransaction::TYPE_CONSULTATION_REFUND, WalletTransaction::TYPE_REFUND])
                ->sum('amount'),
        ];

        return view('livewire.account.wallet-page', [
            'wallet' => $wallet,
            'transactions' => $query->paginate(15),
            'stats' => $stats,
            'types' => WalletTransaction::TYPES,
            'statuses' => WalletTransaction::STATUSES,
            'FormatHelper' => FormatHelper::class,
        ]);
    }
}
