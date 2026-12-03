<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Services\MarketerOrderWorkflowService;
use Livewire\Component;

class OrderReview extends Component
{
    public MarketerOrder $order;

    public string $admin_notes = '';

    public string $approved_amount = '';

    public string $reason = '';

    public function mount(MarketerOrder $order): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->order = $order->load(['customer', 'product', 'marketer', 'events.actor', 'commission']);
        $this->admin_notes = (string) ($order->admin_notes ?? '');
        $this->approved_amount = (string) $order->commissionBaseAmount();
    }

    public function markUnderReview(MarketerOrderWorkflowService $workflow): void
    {
        $this->order = $workflow->markUnderReview($this->order, auth()->user());
        $this->order->load(['customer', 'product', 'marketer', 'events.actor', 'commission']);
        session()->flash('success', 'وضعیت به «در حال بررسی» تغییر کرد.');
    }

    public function approve(MarketerOrderWorkflowService $workflow): void
    {
        $this->validate([
            'approved_amount' => 'nullable|numeric|min:0',
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $this->order = $workflow->approve(
            $this->order,
            auth()->user(),
            $this->approved_amount !== '' ? $this->approved_amount : null,
            $this->admin_notes !== '' ? $this->admin_notes : null,
        );
        $this->order->load(['customer', 'product', 'marketer', 'events.actor', 'commission']);
        session()->flash('success', 'سفارش تأیید و پورسانت ثبت شد.');
    }

    public function reject(MarketerOrderWorkflowService $workflow): void
    {
        $this->validate(['reason' => 'required|string|min:3|max:500']);
        $this->order = $workflow->reject($this->order, auth()->user(), $this->reason);
        $this->order->load(['customer', 'product', 'marketer', 'events.actor', 'commission']);
        $this->reason = '';
        session()->flash('success', 'سفارش رد شد.');
    }

    public function returnToDraft(MarketerOrderWorkflowService $workflow): void
    {
        $this->validate(['reason' => 'required|string|min:3|max:500']);
        $this->order = $workflow->returnToDraft($this->order, auth()->user(), $this->reason);
        $this->order->load(['customer', 'product', 'marketer', 'events.actor', 'commission']);
        $this->reason = '';
        session()->flash('success', 'سفارش به پیش‌نویس بازگردانده شد.');
    }

    public function cancel(MarketerOrderWorkflowService $workflow): void
    {
        $this->validate(['reason' => 'required|string|min:3|max:500']);
        $this->order = $workflow->cancel($this->order, auth()->user(), $this->reason);
        $this->order->load(['customer', 'product', 'marketer', 'events.actor', 'commission']);
        $this->reason = '';
        session()->flash('success', 'سفارش لغو شد.');
    }

    public function render()
    {
        return view('livewire.admin.marketer.order-review', [
            'statuses' => MarketerOrder::STATUSES,
        ])->layout('admin.layouts.master');
    }
}