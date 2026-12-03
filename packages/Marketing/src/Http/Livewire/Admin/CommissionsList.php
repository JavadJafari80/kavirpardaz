<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Marketing\Models\MarketerCommission;
use Packages\Marketing\Services\CommissionService;
use Livewire\Attributes\On;
use Livewire\Component;

class CommissionsList extends Component
{
    public string $search = '';

    public string $status = '';

    public ?int $reverseId = null;

    public string $reverse_reason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    #[On('openCommissionReverse')]
    public function openReverse(int $commissionId): void
    {
        $this->reverseId = $commissionId;
    }

    public function reverse(int $id, CommissionService $commissions): void
    {
        $this->validate(['reverse_reason' => 'required|string|min:3|max:500']);
        $commission = MarketerCommission::query()->findOrFail($id);
        $commissions->reverse($commission, auth()->user(), $this->reverse_reason);
        $this->reverse_reason = '';
        $this->reverseId = null;
        session()->flash('success', 'پورسانت برگشت داده شد.');
        $this->dispatch('pg:eventRefresh-admin-marketer-commissions-table');
    }

    public function render()
    {
        return view('livewire.admin.marketer.commissions-list', [
            'filters' => [
                'search' => $this->search,
                'status' => $this->status,
            ],
        ])->layout('admin.layouts.master');
    }
}
