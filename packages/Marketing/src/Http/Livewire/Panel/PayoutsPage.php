<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use Packages\Marketing\Services\MarketerPayoutService;
use App\Services\Wallet\WalletService;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;

#[Title('درخواست تسویه | پنل بازاریاب')]
class PayoutsPage extends MarketerPage
{
    public string $amount = '';

    public string $iban = '';

    public string $account_holder = '';

    public string $description = '';

    public function mount(): void
    {
        $profile = auth()->user()->marketerProfile;
        if ($profile?->iban) {
            $this->iban = $profile->iban;
        }
        if ($profile?->bank_account_holder) {
            $this->account_holder = $profile->bank_account_holder;
        }
    }

    public function requestPayout(MarketerPayoutService $payouts): void
    {
        $this->validate([
            'amount' => 'required|numeric|min:10000',
            'iban' => 'required|string|min:26|max:30',
            'account_holder' => 'required|string|min:3|max:120',
            'description' => 'nullable|string|max:500',
        ], [], [
            'amount' => 'مبلغ',
            'iban' => 'شبا',
            'account_holder' => 'نام صاحب حساب',
            'description' => 'توضیح',
        ]);

        $payouts->request(auth()->user(), [
            'amount' => $this->amount,
            'iban' => $this->iban,
            'account_holder' => $this->account_holder,
            'description' => $this->description !== '' ? $this->description : null,
        ]);

        $this->reset(['amount', 'description']);
        session()->flash('success', 'درخواست تسویه ثبت شد.');
        $this->dispatch('pg:eventRefresh-marketer-payouts-table');
    }

    #[On('notify')]
    public function onNotify(string $type = 'success', string $message = ''): void
    {
        if ($type === 'success') {
            session()->flash('success', $message);
        } else {
            session()->flash('error', $message);
        }
    }

    public function render(WalletService $wallets)
    {
        return view('livewire.marketer.payouts-page', [
            'available' => $wallets->availableBalance(auth()->user()),
        ]);
    }
}
