<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Customers\Models\Customer;
use Packages\Marketing\Models\MarketerCommission;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Models\MarketerPayoutRequest;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Marketing\Services\MarketerDashboardService;
use Livewire\Component;

class Reports extends Component
{
    public string $from = '';

    public string $to = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->from = now()->subDays(30)->toDateString();
        $this->to = now()->toDateString();
    }

    public function render(MarketerDashboardService $dashboard)
    {
        $from = $this->from !== '' ? $this->from.' 00:00:00' : null;
        $to = $this->to !== '' ? $this->to.' 23:59:59' : null;

        $ordersQuery = MarketerOrder::query();
        $commissionsQuery = MarketerCommission::query()->where('status', MarketerCommission::STATUS_CREDITED);
        $customersQuery = Customer::query()->whereNotNull('marketer_user_id');
        $payoutsQuery = MarketerPayoutRequest::query();

        if ($from) {
            $ordersQuery->where('created_at', '>=', $from);
            $commissionsQuery->where('created_at', '>=', $from);
            $customersQuery->where('created_at', '>=', $from);
            $payoutsQuery->where('created_at', '>=', $from);
        }
        if ($to) {
            $ordersQuery->where('created_at', '<=', $to);
            $commissionsQuery->where('created_at', '<=', $to);
            $customersQuery->where('created_at', '<=', $to);
            $payoutsQuery->where('created_at', '<=', $to);
        }

        $rangeStats = [
            'orders' => (clone $ordersQuery)->count(),
            'orders_approved' => (clone $ordersQuery)->where('status', MarketerOrder::STATUS_APPROVED)->count(),
            'sales' => (string) (clone $ordersQuery)->where('status', MarketerOrder::STATUS_APPROVED)->sum('approved_amount'),
            'commissions' => (string) (clone $commissionsQuery)->sum('commission_amount'),
            'customers' => (clone $customersQuery)->count(),
            'payouts_paid' => (string) (clone $payoutsQuery)->where('status', MarketerPayoutRequest::STATUS_PAID)->sum('paid_amount'),
        ];

        $topMarketers = MarketerOrder::query()
            ->selectRaw('marketer_user_id, COUNT(*) as orders_count, SUM(CASE WHEN status = ? THEN approved_amount ELSE 0 END) as sales_total', [MarketerOrder::STATUS_APPROVED])
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->groupBy('marketer_user_id')
            ->orderByDesc('sales_total')
            ->limit(10)
            ->get()
            ->load('marketer');

        return view('livewire.admin.marketer.reports', [
            'overview' => $dashboard->forAdmin(),
            'rangeStats' => $rangeStats,
            'topMarketers' => $topMarketers,
            'marketersApproved' => MarketerProfile::query()->where('status', MarketerProfile::STATUS_APPROVED)->count(),
        ])->layout('admin.layouts.master');
    }
}