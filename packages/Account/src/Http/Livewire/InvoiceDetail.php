<?php

namespace Packages\Account\Http\Livewire;

use Packages\Sales\Models\Order;
use Packages\Sales\Models\Quote;
use App\Services\Account\AccountService;
use Packages\Sales\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

class InvoiceDetail extends AccountPage
{
    public Quote $quote;

    public function mount(Quote $quote): void
    {
        abort_unless(app(AccountService::class)->findQuoteFor(auth()->user(), $quote), 404);

        $this->quote = $quote->load(['customer', 'items']);
    }

    /** تبدیل پیش‌فاکتور پذیرفته‌شده به سفارش و رفتن به صفحه پرداخت موجود */
    public function convertAndPay()
    {
        try {
            $order = app(OrderService::class)->createFromQuote($this->quote);
            // اتصال سفارش به کاربر
            $order->update(['user_id' => Auth::id()]);

            session()->flash('account_success', 'سفارش '.$order->order_number.' از پیش‌فاکتور شما ساخته شد. برای تکمیل خرید، پرداخت را انجام دهید.');

            // صفحه پرداخت موجود سیستم checkout
            return redirect()->route('checkout.payment', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            session()->flash('account_error', $e->errors()['quote'][0] ?? 'تبدیل پیش‌فاکتور ممکن نیست.');

            return null;
        }
    }

    #[Title('جزئیات پیش‌فاکتور | پنل کاربری')]
    public function render()
    {
        return view('livewire.account.invoice-detail', [
            'statuses' => Quote::STATUSES,
        ]);
    }
}
