<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Marketing\Services\MarketerDashboardService;
use Livewire\Component;

class Dashboard extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function render(MarketerDashboardService $dashboard)
    {
        return view('livewire.admin.marketer.dashboard', [
            'stats' => $dashboard->forAdmin(),
        ])->layout('admin.layouts.master');
    }
}