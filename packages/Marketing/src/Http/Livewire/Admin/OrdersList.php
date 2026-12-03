<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Marketing\Models\MarketerOrder;
use Livewire\Component;

class OrdersList extends Component
{
    public string $status = '';

    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function render()
    {
        return view('livewire.admin.marketer.orders-list', [
            'filters' => [
                'search' => $this->search,
                'status' => $this->status,
            ],
            'statuses' => MarketerOrder::STATUSES,
        ])->layout('admin.layouts.master');
    }
}
