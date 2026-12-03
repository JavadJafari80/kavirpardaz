<?php

namespace Packages\Store\Http\Livewire\Public;

use Packages\Store\Models\StoreOrder;
use Livewire\Component;

class PaymentResult extends Component
{
    public StoreOrder $order;

    public function mount(string $orderNumber, string $trackingCode): void
    {
        $this->order = StoreOrder::findByTracking($orderNumber, $trackingCode)
            ?? abort(404);
    }

    public function render()
    {
        return view('livewire.public.shop.payment-result', [
            'order' => $this->order->load(['items', 'payments']),
        ])->layout('layouts.public');
    }
}
