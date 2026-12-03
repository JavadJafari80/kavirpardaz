<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Customers\Models\Customer;
use App\Models\User;
use Packages\Marketing\Services\MarketerCustomerService;
use Livewire\Attributes\On;
use Livewire\Component;

class CustomersList extends Component
{
    public string $search = '';

    public ?int $transferCustomerId = null;

    public ?int $to_marketer_user_id = null;

    public string $transfer_reason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    #[On('openMarketerTransfer')]
    public function openTransfer(int $customerId): void
    {
        $this->transferCustomerId = $customerId;
    }

    public function transfer(MarketerCustomerService $customers): void
    {
        $this->validate([
            'transferCustomerId' => 'required|exists:customers,id',
            'transfer_reason' => 'required|string|min:3|max:500',
            'to_marketer_user_id' => 'nullable|exists:users,id',
        ]);

        $customer = Customer::query()->findOrFail($this->transferCustomerId);
        $to = $this->to_marketer_user_id ? User::query()->findOrFail($this->to_marketer_user_id) : null;

        $customers->transferOwnership($customer, $to, auth()->user(), $this->transfer_reason);

        $this->reset(['transferCustomerId', 'to_marketer_user_id', 'transfer_reason']);
        session()->flash('success', 'مالکیت مذاکره به‌روزرسانی شد.');
        $this->dispatch('pg:eventRefresh-admin-marketer-customers-table');
    }

    public function render()
    {
        $marketers = User::query()
            ->whereHas('marketerProfile', fn ($q) => $q->where('status', 'approved'))
            ->orderBy('name')
            ->get(['id', 'name', 'last_name', 'phone']);

        return view('livewire.admin.marketer.customers-list', [
            'filters' => ['search' => $this->search],
            'marketers' => $marketers,
        ])->layout('admin.layouts.master');
    }
}
