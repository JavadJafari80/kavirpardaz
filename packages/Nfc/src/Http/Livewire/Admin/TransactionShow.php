<?php

namespace Packages\Nfc\Http\Livewire\Admin;

use Livewire\Component;
use Packages\Nfc\Models\NfcPayment;
use Packages\Nfc\Services\NfcNotificationService;
use Packages\Nfc\Services\NfcPaymentService;

class TransactionShow extends Component
{
    public NfcPayment $payment;

    public function mount(NfcPayment $payment): void
    {
        $this->payment = $payment;
    }

    public function resend(string $type, NfcNotificationService $notifications): void
    {
        $notifications->resend($this->payment, $type);
        $this->payment->refresh();
        session()->flash('success', 'ارسال مجدد پیامک در صف قرار گرفت.');
    }

    public function recheck(NfcPaymentService $payments): void
    {
        $this->payment = $payments->recheck($this->payment);
        session()->flash('success', 'وضعیت پرداخت دوباره بررسی شد.');
    }

    public function render()
    {
        return view('livewire.admin.nfc.transaction-show', [
            'payment' => $this->payment->load('notifications'),
        ])->layout('admin.layouts.master');
    }
}
