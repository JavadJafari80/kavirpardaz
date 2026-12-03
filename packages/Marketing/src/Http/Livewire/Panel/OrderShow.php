<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Services\MarketerOrderService;
use Packages\Marketing\Services\MarketerOrderWorkflowService;
use Livewire\Attributes\Title;

#[Title('جزئیات سفارش | پنل بازاریاب')]
class OrderShow extends MarketerPage
{
    public MarketerOrder $order;

    public string $cancelReason = '';

    public function mount(MarketerOrder $order, MarketerOrderService $orders): void
    {
        $orders->assertOwned($order, auth()->user());
        $this->order = $order->load(['customer', 'product', 'events.actor', 'commission']);
    }

    public function cancel(MarketerOrderWorkflowService $workflow): void
    {
        $this->validate(['cancelReason' => 'required|string|min:3|max:500']);

        $this->order = $workflow->cancel($this->order, auth()->user(), $this->cancelReason);
        $this->order->load(['customer', 'product', 'events.actor', 'commission']);
        $this->cancelReason = '';
        session()->flash('success', 'سفارش لغو شد.');
    }

    public function render()
    {
        return view('livewire.marketer.order-show', [
            'statuses' => MarketerOrder::STATUSES,
        ]);
    }
}