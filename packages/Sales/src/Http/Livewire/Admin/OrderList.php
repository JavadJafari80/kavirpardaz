<?php

namespace Packages\Sales\Http\Livewire\Admin;

use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use App\Services\ActivityLogger;
use Livewire\Attributes\Validate;
use Livewire\Component;

class OrderList extends Component
{
    public $orders = [];

    public $lastPage = 1;

    public $search = '';

    public $statusFilter = '';

    public $paymentStatusFilter = '';

    public $customerFilter = '';

    public $customers = [];

    public $statuses = [];

    public $paymentStatuses = [];

    public array $filters = [
        'search' => '',
        'status' => '',
        'payment_status' => '',
        'customer' => '',
    ];

    public bool $showForm = false;

    public ?int $editingId = null;

    #[Validate('required|exists:customers,id')]
    public $customer_id = null;

    #[Validate('required|string|max:100')]
    public $order_number = '';

    #[Validate('required|in:pending_payment,payment_processing,paid,processing,completed,cancelled,refunded')]
    public $status = Order::STATUS_PENDING_PAYMENT;

    #[Validate('required|in:unpaid,processing,paid,failed,refunded')]
    public $payment_status = Order::PAYMENT_UNPAID;

    #[Validate('required|in:pending,processing,completed,cancelled')]
    public $fulfillment_status = Order::FULFILLMENT_PENDING;

    #[Validate('nullable|numeric|min:0')]
    public $subtotal = 0;

    #[Validate('nullable|numeric|min:0')]
    public $discount_amount = 0;

    #[Validate('nullable|numeric|min:0')]
    public $tax_amount = 0;

    #[Validate('nullable|string')]
    public $internal_notes = '';

    public function mount(): void
    {
        $this->customers = Customer::orderBy('full_name')->get();
        $this->statuses = Order::STATUSES;
        $this->paymentStatuses = Order::PAYMENT_STATUSES;
        $this->filters = [
            'search' => $this->search,
            'status' => $this->statusFilter,
            'payment_status' => $this->paymentStatusFilter,
            'customer' => $this->customerFilter,
        ];
        $this->loadOrders();
    }

    public function loadOrders(): void
    {
        $this->filters = [
            'search' => $this->search,
            'status' => $this->statusFilter,
            'payment_status' => $this->paymentStatusFilter,
            'customer' => $this->customerFilter,
        ];

        $query = Order::with(['customer', 'assignedUser', 'payments'])
            ->when($this->search, fn ($q) => $q->where(function ($query) {
                $query->where('order_number', 'like', "%{$this->search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', "%{$this->search}%"));
            }))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->paymentStatusFilter, fn ($q) => $q->where('payment_status', $this->paymentStatusFilter))
            ->when($this->customerFilter, fn ($q) => $q->where('customer_id', $this->customerFilter))
            ->orderByDesc('created_at');

        $perPage = 15;
        $page = request()->get('page', 1);
        $results = $query->paginate($perPage, ['*'], 'page', $page);

        $this->orders = $results->items();
        $this->lastPage = $results->lastPage();
    }

    public function updatedSearch(): void
    {
        $this->filters['search'] = $this->search;
        $this->loadOrders();
    }

    public function updatedStatusFilter(): void
    {
        $this->filters['status'] = $this->statusFilter;
        $this->loadOrders();
    }

    public function updatedPaymentStatusFilter(): void
    {
        $this->filters['payment_status'] = $this->paymentStatusFilter;
        $this->loadOrders();
    }

    public function updatedCustomerFilter(): void
    {
        $this->filters['customer'] = $this->customerFilter;
        $this->loadOrders();
    }

    public function openForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->customer_id = null;
        $this->order_number = 'O-'.now()->format('Ymd').'-'.strtoupper(\App\Helpers\GeneralHelper::generateRandomCode(6, 'alphanumeric'));
        $this->status = Order::STATUS_PENDING_PAYMENT;
        $this->payment_status = Order::PAYMENT_UNPAID;
        $this->fulfillment_status = Order::FULFILLMENT_PENDING;
        $this->subtotal = 0;
        $this->discount_amount = 0;
        $this->tax_amount = 0;
        $this->internal_notes = '';
        $this->showForm = true;
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function save(): void
    {
        $this->validate();

        try {
            $total = bcadd(bcsub(bcadd((string) $this->subtotal, '0', 2), (string) $this->discount_amount, 2), (string) $this->tax_amount, 2);

            $order = Order::create([
                'order_number' => $this->order_number,
                'customer_id' => $this->customer_id,
                'status' => $this->status,
                'payment_status' => $this->payment_status,
                'fulfillment_status' => $this->fulfillment_status,
                'subtotal' => (string) $this->subtotal,
                'discount_amount' => (string) $this->discount_amount,
                'tax_amount' => (string) $this->tax_amount,
                'total_amount' => $total,
                'paid_amount' => '0.00',
                'internal_notes' => $this->internal_notes ?: null,
            ]);

            ActivityLogger::log('create', 'ایجاد سفارش '.$order->order_number.' — مبلغ '.$order->total_amount, 'crm', $order);
            session()->flash('success', 'سفارش ایجاد شد.');
            $this->closeForm();
            $this->loadOrders();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ایجاد سفارش: '.$e->getMessage());
        }
    }

    public function updateOrderStatus(int $orderId, string $newStatus): void
    {
        $order = Order::findOrFail($orderId);

        if (! $order->canTransitionTo($newStatus)) {
            session()->flash('error', 'تغيير وضعیت مجاز نیست.');

            return;
        }

        $order->update(['status' => $newStatus]);
        ActivityLogger::log('update', 'تغییر وضعیت سفارش '.$order->order_number.' -> '.$newStatus, 'crm', $order);
        session()->flash('success', 'وضعیت سفارش تغییر کرد.');
        $this->loadOrders();
    }

    public function destroy(int $orderId): void
    {
        $order = Order::findOrFail($orderId);
        $number = $order->order_number;
        $order->delete();
        ActivityLogger::log('delete', 'حذف سفارش '.$number, 'crm');
        session()->flash('success', 'سفارش حذف شد.');
        $this->loadOrders();
    }

    public function deleteOrder(int $orderId): void
    {
        $this->destroy($orderId);
    }

    public function render()
    {
        return view('livewire.admin.crm.order-list', [
            'customers' => $this->customers,
            'statuses' => $this->statuses,
            'paymentStatuses' => $this->paymentStatuses,
        ])->layout('admin.layouts.master');
    }
}
