<?php

namespace Packages\Account\Http\Livewire;

use Packages\Sales\Models\Order;
use App\Services\Account\AccountService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class OrderDetail extends AccountPage
{
    public Order $order;

    public function mount(Order $order): void
    {
        // ضد IDOR — سفارش دیگران 404 می‌شود
        abort_unless(app(AccountService::class)->findOrderFor(auth()->user(), $order), 404);

        $this->order = $order->load(['items', 'payments', 'customer', 'quote']);
    }

    #[Title('جزئیات سفارش | پنل کاربری')]
    public function render()
    {
        return view('livewire.account.order-detail');
    }
}
