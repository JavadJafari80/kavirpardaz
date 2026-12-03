<?php

namespace Packages\Sales\Http\Livewire\Admin;

use Packages\Sales\Models\Order;
use App\Models\Payment;
use App\Services\ActivityLogger;
use Livewire\Component;

class OrderDetail extends Component
{
    public Order $order;

    public string $newStatus = '';

    public string $newPaymentStatus = '';

    public function mount(Order $order): void
    {
        $this->order = $order->load(['customer', 'assignedUser', 'items.product', 'payments']);
        $this->newStatus = $order->status;
        $this->newPaymentStatus = $order->payment_status;
    }

    public function updateStatus(): void
    {
        if ($this->newStatus === $this->order->status) {
            return;
        }

        if (! $this->order->canTransitionTo($this->newStatus)) {
            session()->flash('error', 'تغيير وضعیت مجاز نیست.');

            return;
        }

        $this->order->update(['status' => $this->newStatus]);
        ActivityLogger::log('update', 'تغییر وضعیت سفارش '.$this->order->order_number.' -> '.$this->newStatus, 'crm', $this->order);
        session()->flash('success', 'وضعیت سفارش تغییر کرد.');
        $this->order = $this->order->fresh();
        $this->newStatus = $this->order->status;
    }

    public function updatePaymentStatus(): void
    {
        if ($this->newPaymentStatus === $this->order->payment_status) {
            return;
        }

        $this->order->update(['payment_status' => $this->newPaymentStatus]);

        if ($this->newPaymentStatus === Order::PAYMENT_PAID) {
            $this->order->update(['paid_amount' => $this->order->total_amount]);
            if ($this->order->canTransitionTo(Order::STATUS_PAID)) {
                $this->order->update(['status' => Order::STATUS_PAID]);
            }
        }

        ActivityLogger::log('update', 'تغییر وضعیت پرداخت سفارش '.$this->order->order_number.' -> '.$this->newPaymentStatus, 'crm', $this->order);
        session()->flash('success', 'وضعیت پرداخت تغییر کرد.');
        $this->order = $this->order->fresh();
        $this->newPaymentStatus = $this->order->payment_status;
        $this->newStatus = $this->order->status;
    }

    public function render()
    {
        return view('livewire.admin.crm.order-detail', [
            'statusLabels' => Order::STATUSES,
            'paymentStatusLabels' => Order::PAYMENT_STATUSES,
            'orderStatuses' => Order::STATUSES,
            'paymentStatuses' => Order::PAYMENT_STATUSES,
        ])->layout('admin.layouts.master');
    }
}
