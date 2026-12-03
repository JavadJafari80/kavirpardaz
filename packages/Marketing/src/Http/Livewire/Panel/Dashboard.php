<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Services\MarketerDashboardService;
use Livewire\Attributes\Title;

#[Title('داشبورد | پنل بازاریاب')]
class Dashboard extends MarketerPage
{
    public function render(MarketerDashboardService $dashboard)
    {
        $user = auth()->user();
        $stats = $dashboard->forMarketer($user);

        $recentOrders = MarketerOrder::query()
            ->where('marketer_user_id', $user->id)
            ->with(['customer', 'product'])
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('livewire.marketer.dashboard', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
        ]);
    }
}