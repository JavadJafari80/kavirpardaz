<?php

namespace App\Livewire\Admin\Hardware;

use App\Models\Hardware\HwOrderShipment;
use App\Models\Hardware\HwOrderStatusHistory;
use Packages\Sales\Models\Order;
use App\Services\Hardware\HardwareAccessService;
use App\Services\Hardware\HardwareShipmentService;
use App\Services\Hardware\StockReservationService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class OrderList extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $detailId = null;

    public string $trackingCode = '';

    public string $newStatus = '';

    public function show(int $id): void
    {
        $this->detailId = $id;
        $order = Order::findOrFail($id);
        $shipment = HwOrderShipment::where('order_id', $order->id)->first();
        $this->trackingCode = (string) ($shipment?->tracking_code ?? '');
        $this->newStatus = $order->status;
    }

    public function close(): void
    {
        $this->detailId = null;
    }

    public function updateStatus(HardwareAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/hardware/orders');
        $order = Order::where('source', Order::SOURCE_HARDWARE)->findOrFail($this->detailId);
        $from = $order->status;

        if ($order->canTransitionTo($this->newStatus)) {
            $order->update(['status' => $this->newStatus]);
            HwOrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $this->newStatus,
                'user_id' => Auth::id(),
            ]);
            session()->flash('success', 'وضعیت سفارش به‌روز شد.');
        }
    }

    public function ship(HardwareShipmentService $shipments): void
    {
        $shipment = HwOrderShipment::where('order_id', $this->detailId)->firstOrFail();
        $shipments->markShipped($shipment, $this->trackingCode, Auth::user());
        session()->flash('success', 'مرسوله ارسال شد.');
    }

    public function deliver(HardwareShipmentService $shipments): void
    {
        $shipment = HwOrderShipment::where('order_id', $this->detailId)->firstOrFail();
        $shipments->markDelivered($shipment, Auth::user());
        session()->flash('success', 'مرسوله تحویل شد.');
    }

    public function retryInventory(StockReservationService $reservations, HardwareAccessService $access): void
    {
        $access->assertCanAccess(Auth::user(), 'admin/hardware/orders');
        $order = Order::findOrFail($this->detailId);
        $ok = $reservations->retryCommitForPaidOrder($order);
        session()->flash($ok ? 'success' : 'error', $ok ? 'موجودی کسر شد.' : 'کسر موجودی ناموفق بود.');
    }

    public function render()
    {
        $orders = Order::query()
            ->where('source', Order::SOURCE_HARDWARE)
            ->when($this->search !== '', fn ($q) => $q->where('order_number', 'like', '%'.$this->search.'%')
                ->orWhere('buyer_mobile', 'like', '%'.$this->search.'%'))
            ->latest()
            ->paginate(20);

        $detail = $this->detailId
            ? Order::with(['items', 'payments'])->find($this->detailId)
            : null;

        $shipment = $detail ? HwOrderShipment::where('order_id', $detail->id)->first() : null;
        $history = $detail
            ? HwOrderStatusHistory::where('order_id', $detail->id)->latest()->get()
            : collect();

        return view('livewire.admin.hardware.order-list', compact('orders', 'detail', 'shipment', 'history'))
            ->extends('admin.layouts.master')->section('main');
    }
}
