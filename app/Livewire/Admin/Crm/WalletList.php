<?php

namespace App\Livewire\Admin\Crm;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\Wallet\WalletReconciliationService;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WalletList extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function exportCsv(): StreamedResponse
    {
        $filename = 'wallets-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['wallet_id', 'user_id', 'name', 'email', 'phone', 'available', 'held', 'total']);

            Wallet::query()
                ->with('user')
                ->orderByDesc('id')
                ->chunk(200, function ($rows) use ($out) {
                    foreach ($rows as $wallet) {
                        fputcsv($out, [
                            $wallet->id,
                            $wallet->user_id,
                            trim(($wallet->user?->name ?? '').' '.($wallet->user?->last_name ?? '')),
                            $wallet->user?->email,
                            $wallet->user?->phone,
                            $wallet->available_balance,
                            $wallet->held_balance,
                            $wallet->totalBalance(),
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render(WalletReconciliationService $reconciliation)
    {
        $query = Wallet::query()
            ->with('user')
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->whereHas('user', function ($u) use ($term) {
                    $u->where('name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->orderByDesc('id');

        $totals = [
            'wallets' => Wallet::query()->count(),
            'available' => (string) Wallet::query()->sum('available_balance'),
            'held' => (string) Wallet::query()->sum('held_balance'),
            'tx' => WalletTransaction::query()->where('status', WalletTransaction::STATUS_COMPLETED)->count(),
            'mismatches' => $reconciliation->mismatches(20)->count(),
        ];

        return view('livewire.admin.crm.wallet-list', [
            'wallets' => $query->paginate(20),
            'totals' => $totals,
        ])->layout('admin.layouts.master');
    }
}
