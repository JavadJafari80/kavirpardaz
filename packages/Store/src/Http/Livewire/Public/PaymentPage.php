<?php

namespace Packages\Store\Http\Livewire\Public;

use Packages\Store\Models\StoreOrder;
use Packages\Store\Services\StoreOrderPriceService;
use Packages\Store\Services\StoreStockReservationService;
use Livewire\Component;

class PaymentPage extends Component
{
    public StoreOrder $order;

    /** @var array<int, int> */
    public array $quantities = [];

    public function mount(string $orderNumber, string $trackingCode): void
    {
        $this->order = StoreOrder::findByTracking($orderNumber, $trackingCode)
            ?? abort(404);
        $this->syncQuantities();
    }

    public function saveQuantity(int $itemId, StoreOrderPriceService $prices, StoreStockReservationService $reservations): void
    {
        $this->guardEditable();
        $quantity = (int) ($this->quantities[$itemId] ?? 0);
        $prices->updateQuantity($this->order, $itemId, $quantity, $reservations);
        $this->order->refresh();
        $this->syncQuantities();
    }

    public function removeItem(int $itemId, StoreOrderPriceService $prices, StoreStockReservationService $reservations): void
    {
        $this->guardEditable();
        $prices->removeItem($this->order, $itemId, $reservations);
        $this->order->refresh();
        $this->syncQuantities();
    }

    public function render()
    {
        $order = $this->order->load('items');

        return view('livewire.public.shop.payment-page', [
            'order' => $order,
            'mayPay' => $order->mayBePaidBy(auth()->user()),
            'stockIssues' => $order->isPayable()
                ? app(StoreStockReservationService::class)->stockIssues($order)
                : [],
            'priceReview' => $order->pendingPriceReview(),
        ])->layout('layouts.public');
    }

    private function guardEditable(): void
    {
        $this->order->refresh();
        if (! $this->order->mayBePaidBy(auth()->user())) {
            abort(403);
        }
    }

    private function syncQuantities(): void
    {
        $this->quantities = [];
        foreach ($this->order->items as $item) {
            $this->quantities[$item->id] = (int) $item->quantity;
        }
    }
}
