<?php

namespace Packages\Account\Http\Livewire;

use App\Services\Wallet\WalletTopUpService;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;

#[Title('شارژ کیف پول | پنل کاربری')]
class WalletCharge extends AccountPage
{
    #[Validate('required|numeric|min:10000|max:500000000')]
    public string $amount = '';

    public function charge(WalletTopUpService $topUp)
    {
        $this->validate([
            'amount' => ['required', 'numeric', 'min:10000', 'max:500000000'],
        ], [
            'amount.required' => 'مبلغ شارژ را وارد کنید.',
            'amount.min' => 'حداقل مبلغ شارژ ۱۰٬۰۰۰ تومان است.',
            'amount.max' => 'سقف مبلغ شارژ رعایت نشده است.',
        ]);

        $order = $topUp->createTopUpOrder(auth()->user(), (string) $this->amount);

        return redirect()->route('checkout.payment', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]);
    }

    public function render()
    {
        return view('livewire.account.wallet-charge');
    }
}
