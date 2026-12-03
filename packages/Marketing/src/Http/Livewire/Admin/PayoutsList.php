<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Marketing\Models\MarketerPayoutRequest;
use Packages\Marketing\Services\MarketerPayoutService;
use Livewire\Attributes\On;
use Livewire\Component;

class PayoutsList extends Component
{
    public string $status = '';

    public string $search = '';

    public ?int $actingId = null;

    public string $payment_tracking_code = '';

    public string $paid_amount = '';

    public string $reason = '';

    public string $notes = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    #[On('openAdminPayoutActions')]
    public function openActions(int $requestId): void
    {
        $this->actingId = $requestId;
        $this->resetValidation();
    }

    public function approve(int $id, MarketerPayoutService $payouts): void
    {
        $request = MarketerPayoutRequest::query()->findOrFail($id);
        $payouts->approve($request, auth()->user());
        session()->flash('success', 'درخواست تأیید شد.');
        $this->dispatch('pg:eventRefresh-admin-marketer-payouts-table');
    }

    public function markPaid(int $id, MarketerPayoutService $payouts): void
    {
        $this->validate(['payment_tracking_code' => 'required|string|min:3|max:120']);
        $request = MarketerPayoutRequest::query()->findOrFail($id);
        $payouts->markPaid(
            $request,
            auth()->user(),
            $this->payment_tracking_code,
            $this->paid_amount !== '' ? $this->paid_amount : null,
            $this->notes !== '' ? $this->notes : null,
        );
        $this->reset(['actingId', 'payment_tracking_code', 'paid_amount', 'notes']);
        session()->flash('success', 'پرداخت ثبت شد.');
        $this->dispatch('pg:eventRefresh-admin-marketer-payouts-table');
    }

    public function reject(int $id, MarketerPayoutService $payouts): void
    {
        $this->validate(['reason' => 'required|string|min:3|max:500']);
        $request = MarketerPayoutRequest::query()->findOrFail($id);
        $payouts->reject($request, auth()->user(), $this->reason);
        $this->reset(['actingId', 'reason']);
        session()->flash('success', 'درخواست رد شد.');
        $this->dispatch('pg:eventRefresh-admin-marketer-payouts-table');
    }

    public function render()
    {
        return view('livewire.admin.marketer.payouts-list', [
            'filters' => [
                'search' => $this->search,
                'status' => $this->status,
            ],
            'statuses' => MarketerPayoutRequest::STATUSES,
            'actingRequest' => $this->actingId
                ? MarketerPayoutRequest::query()->with('marketer')->find($this->actingId)
                : null,
        ])->layout('admin.layouts.master');
    }
}
