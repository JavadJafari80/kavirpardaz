<?php

namespace App\Livewire\Admin\Crm;

use App\Models\Payment;
use Livewire\Component;

class PaymentList extends Component
{
    public $payments = [];

    public $lastPage = 1;

    public $search = '';

    public $statusFilter = '';

    public $gatewayFilter = '';

    public $statuses = [];

    public array $filters = [
        'search' => '',
        'status' => '',
        'gateway' => '',
    ];

    public function mount(): void
    {
        $this->statuses = Payment::STATUSES;
        $this->filters = [
            'search' => $this->search,
            'status' => $this->statusFilter,
            'gateway' => $this->gatewayFilter,
        ];
        $this->loadPayments();
    }

    public function loadPayments(): void
    {
        $this->filters = [
            'search' => $this->search,
            'status' => $this->statusFilter,
            'gateway' => $this->gatewayFilter,
        ];

        $query = Payment::with(['order', 'customer'])
            ->when($this->search, fn ($q) => $q->where(function ($query) {
                $query->where('transaction_reference', 'like', "%{$this->search}%")
                    ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$this->search}%"));
            }))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->gatewayFilter, fn ($q) => $q->where('gateway', $this->gatewayFilter))
            ->orderByDesc('created_at');

        $perPage = 15;
        $page = request()->get('page', 1);
        $results = $query->paginate($perPage, ['*'], 'page', $page);

        $this->payments = $results->items();
        $this->lastPage = $results->lastPage();
    }

    public function updatedSearch(): void
    {
        $this->filters['search'] = $this->search;
        $this->loadPayments();
    }

    public function updatedStatusFilter(): void
    {
        $this->filters['status'] = $this->statusFilter;
        $this->loadPayments();
    }

    public function updatedGatewayFilter(): void
    {
        $this->filters['gateway'] = $this->gatewayFilter;
        $this->loadPayments();
    }

    public function render()
    {
        return view('livewire.admin.crm.payment-list', [
            'statuses' => $this->statuses,
            'filters' => $this->filters,
        ])->layout('admin.layouts.master');
    }
}
