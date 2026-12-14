<?php

namespace Packages\Store\Http\Livewire\Admin;

use Packages\Store\Models\StoreOrderShipment;
use Packages\Store\Models\StoreOrderStatusHistory;
use Packages\Store\Models\StoreOrder;
use Packages\Store\Services\StoreAccessService;
use Packages\Store\Services\StoreShipmentService;
use Packages\Store\Services\StoreStockReservationService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class OrderList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public ?int $detailId = null;

    public string $trackingCode = '';

    public string $newStatus = '';

    public function show(int $id): void
    {
        $this->detailId = $id;
        $order = StoreOrder::findOrFail($id);
        $shipment = StoreOrderShipment::where('store_order_id', $order->id)->first();
        $this->trackingCode = (string) ($shipment?->tracking_code ?? '');
        $this->newStatus = $order->status;
    }

    public function close(): void
    {
        $this->detailId = null;
    }

    public function updateStatus(StoreAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/store/orders');
        $order = StoreOrder::query()->findOrFail($this->detailId);
        $from = $order->status;

        if ($order->canTransitionTo($this->newStatus)) {
            $order->update(['status' => $this->newStatus]);
            StoreOrderStatusHistory::create([
                'store_order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $this->newStatus,
                'user_id' => Auth::id(),
            ]);
            session()->flash('success', 'وضعیت سفارش به‌روز شد.');
        }
    }

    public function ship(StoreShipmentService $shipments): void
    {
        $shipment = StoreOrderShipment::where('store_order_id', $this->detailId)->firstOrFail();
        $shipments->markShipped($shipment, $this->trackingCode, Auth::user());
        session()->flash('success', 'مرسوله ارسال شد.');
    }

    public function deliver(StoreShipmentService $shipments): void
    {
        $shipment = StoreOrderShipment::where('store_order_id', $this->detailId)->firstOrFail();
        $shipments->markDelivered($shipment, Auth::user());
        session()->flash('success', 'مرسوله تحویل شد.');
    }

    public function retryInventory(StoreStockReservationService $reservations, StoreAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/store/orders');
        $order = StoreOrder::findOrFail($this->detailId);
        $ok = $reservations->retryCommitForPaidOrder($order);
        session()->flash($ok ? 'success' : 'error', $ok ? 'موجودی کسر شد.' : 'کسر موجودی ناموفق بود.');
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $orders = StoreOrder::query()
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('order_number', 'like', $term)
                        ->orWhere('buyer_mobile', 'like', $term);
                });
            })
            ->when($this->statusFilter === 'pending_payment', fn ($q) => $q
                ->whereIn('status', [StoreOrder::STATUS_PENDING_PAYMENT, StoreOrder::STATUS_PAYMENT_PROCESSING])
                ->where('payment_status', '!=', StoreOrder::PAYMENT_PAID))
            ->when($this->statusFilter === 'expired', fn ($q) => $q->where('status', StoreOrder::STATUS_EXPIRED))
            ->when($this->statusFilter === 'paid', fn ($q) => $q
                ->where('payment_status', StoreOrder::PAYMENT_PAID)
                ->where('status', '!=', StoreOrder::STATUS_STOCK_CONFLICT))
            ->when($this->statusFilter === 'stock_conflict', fn ($q) => $q->where('status', StoreOrder::STATUS_STOCK_CONFLICT))
            ->when($this->statusFilter === 'review', fn ($q) => $q->whereIn('status', [StoreOrder::STATUS_STOCK_CONFLICT, StoreOrder::STATUS_REFUNDED]))
            ->latest()
            ->paginate(20);

        $detail = $this->detailId
            ? StoreOrder::with(['items', 'payments'])->find($this->detailId)
            : null;

        $shipment = $detail ? StoreOrderShipment::where('store_order_id', $detail->id)->first() : null;
        $history = $detail
            ? StoreOrderStatusHistory::where('store_order_id', $detail->id)->latest()->get()
            : collect();

        return view('livewire.admin.store.order-list', compact('orders', 'detail', 'shipment', 'history'))
            ->layout('admin.layouts.master');
    }
}
