<?php

namespace Packages\Customers\Http\Livewire;

use App\Models\ActivityLog;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use App\Models\Payment;
use Livewire\Component;

class CustomerDetail extends Component
{
    public Customer $customer;

    public $quotes = [];

    public $orders = [];

    public $payments = [];

    public $activities = [];

    public function mount(Customer $customer): void
    {
        $this->customer = $customer->load(['assignedUser', 'quotes.items', 'orders.items', 'payments']);
        $this->quotes = $this->customer->quotes()->orderByDesc('created_at')->get();
        $this->orders = $this->customer->orders()->with('items')->orderByDesc('created_at')->get();
        $this->payments = $this->customer->payments()->orderByDesc('created_at')->get();
        $this->activities = ActivityLog::where(function ($query) {
            $query->where('subject_type', $this->customer->getMorphClass())
                ->where('subject_id', $this->customer->id)
                ->orWhere('module', 'crm')
                ->where(function ($q) {
                    $q->where('description', 'like', '%'.$this->customer->full_name.'%')
                        ->orWhereNull('subject_type');
                });
        })->orderByDesc('created_at')->limit(30)->get();
    }

    public function render()
    {
        return view('livewire.admin.crm.customer-detail', [
            'statusLabels' => Customer::STATUSES,
            'paymentStatusLabels' => Order::PAYMENT_STATUSES,
            'orderStatusLabels' => Order::STATUSES,
        ])->layout('admin.layouts.master');
    }
}
