<?php

namespace Packages\Store\Http\Livewire\Public;

use Packages\Store\Models\StoreOrder;
use Livewire\Component;

class PaymentPage extends Component
{
    public StoreOrder $order;

    public function mount(string $orderNumber, string $trackingCode): void
    {
        $this->order = StoreOrder::findByTracking($orderNumber, $trackingCode)
            ?? abort(404);
    }

    public function render()
    {
        return view('livewire.public.shop.payment-page', [
            'order' => $this->order->load('items'),
            'mayPay' => $this->order->mayBePaidBy(auth()->user()),
        ])->layout('layouts.public');
    }
}
