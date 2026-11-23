<?php

namespace App\Livewire\Admin\Crm;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\ActivityLogger;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletReconciliationService;
use App\Services\Wallet\WalletService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class WalletDetail extends Component
{
    use WithPagination;

    public Wallet $wallet;

    public string $manualAmount = '';

    public string $manualReason = '';

    public string $manualDirection = 'credit';

    public bool $confirmManual = false;

    public function mount(Wallet $wallet): void
    {
        $this->wallet = $wallet->load('user');
    }

    public function submitManual(WalletLedgerService $ledger, WalletService $wallets): void
    {
        $this->validate([
            'manualAmount' => ['required', 'numeric', 'min:1', 'max:500000000'],
            'manualReason' => ['required', 'string', 'min:5', 'max:500'],
            'manualDirection' => ['required', 'in:credit,debit'],
            'confirmManual' => ['accepted'],
        ], [
            'manualAmount.required' => 'مبلغ الزامی است.',
            'manualReason.required' => 'دلیل اجباری است.',
            'manualReason.min' => 'دلیل باید حداقل ۵ کاراکتر باشد.',
            'confirmManual.accepted' => 'تأیید عملیات الزامی است.',
        ]);

        $amount = number_format((float) $this->manualAmount, 2, '.', '');
        $user = $this->wallet->user;
        if (! $user) {
            throw ValidationException::withMessages(['manualAmount' => 'کاربر کیف پول یافت نشد.']);
        }

        $actor = auth()->user();
        $key = 'manual:'.auth()->id().':'.$this->wallet->id.':'.now()->format('YmdHis').':'.substr(md5($this->manualReason.$amount), 0, 8);

        if ($this->manualDirection === 'credit') {
            $tx = $ledger->credit(
                $user,
                $amount,
                WalletTransaction::TYPE_MANUAL_CREDIT,
                'افزایش دستی: '.$this->manualReason,
                $key,
                $this->wallet,
                null,
                null,
                $actor,
                ['reason' => $this->manualReason]
            );
            ActivityLogger::log(
                'wallet_manual_credit',
                'افزایش دستی کیف پول کاربر #'.$user->id.' به مبلغ '.$amount.' — '.$this->manualReason,
                'crm',
                $this->wallet,
                ['transaction_uuid' => $tx->uuid, 'amount' => $amount]
            );
            session()->flash('success', 'موجودی با موفقیت افزایش یافت.');
        } else {
            $tx = $ledger->debit(
                $user,
                $amount,
                WalletTransaction::TYPE_MANUAL_DEBIT,
                'کسر دستی: '.$this->manualReason,
                $key,
                $this->wallet,
                null,
                null,
                $actor,
                ['reason' => $this->manualReason]
            );
            ActivityLogger::log(
                'wallet_manual_debit',
                'کسر دستی از کیف پول کاربر #'.$user->id.' به مبلغ '.$amount.' — '.$this->manualReason,
                'crm',
                $this->wallet,
                ['transaction_uuid' => $tx->uuid, 'amount' => $amount]
            );
            session()->flash('success', 'مبلغ با موفقیت کسر شد.');
        }

        $this->reset(['manualAmount', 'manualReason', 'confirmManual']);
        $this->manualDirection = 'credit';
        $this->wallet = $wallets->getOrCreateFor($user)->load('user');
        $this->resetPage();
    }

    public function render(WalletReconciliationService $reconciliation)
    {
        $transactions = WalletTransaction::query()
            ->where('wallet_id', $this->wallet->id)
            ->orderByDesc('id')
            ->paginate(20);

        $mismatch = $reconciliation->mismatches(null)
            ->firstWhere('wallet_id', $this->wallet->id);

        return view('livewire.admin.crm.wallet-detail', [
            'transactions' => $transactions,
            'mismatch' => $mismatch,
        ])->layout('admin.layouts.master');
    }
}
