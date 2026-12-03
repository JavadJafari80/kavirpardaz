<?php

namespace App\Livewire\Admin\Reports;

use App\Helpers\FormatHelper;
use Packages\Customers\Models\Customer;
use Packages\Customers\Models\Lead;
use Packages\Sales\Models\Order;
use Packages\Sales\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * گزارش‌ها و تحلیل‌ها — همه اعداد از داده واقعی سیستم
 */
#[Layout('admin.layouts.master')]
class AdminReports extends Component
{
    public string $activeTab = 'sales';

    public int $periodMonths = 6;

    public function changeTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['sales', 'orders', 'products', 'customers', 'staff'], true)
            ? $tab
            : 'sales';
    }

    public function render()
    {
        $steps = FormatHelper::jalaliMonthSteps($this->periodMonths);
        $from = $steps[0]['start'];
        $to = end($steps)['end'];

        return view('livewire.admin.reports.admin-reports', [
            'steps' => $steps,
            'salesRows' => $this->salesRows($steps),
            'salesTotals' => $this->salesTotals($from, $to),
            'orderRows' => $this->orderRows($steps),
            'orderStatuses' => $this->orderStatuses(),
            'productRows' => $this->productRows($from, $to),
            'customerRows' => $this->customerRows($steps),
            'topCustomers' => $this->topCustomers(),
            'leadRows' => $this->leadSummary($steps),
            'staffRows' => $this->staffRows(),
        ]);
    }

    /**
     * فروش ماهانه: پرداخت‌شده و ثبت‌شده
     */
    private function salesRows(array $steps): array
    {
        $rows = [];
        foreach ($steps as $step) {
            $paid = (float) Order::where('payment_status', Order::PAYMENT_PAID)
                ->whereBetween('created_at', [$step['start'], $step['end']])
                ->sum('total_amount');

            $booked = (float) Order::whereBetween('created_at', [$step['start'], $step['end']])
                ->sum('total_amount');

            $paymentsCollected = (float) Payment::where('status', Payment::STATUS_SUCCESS)
                ->whereBetween('paid_at', [$step['start'], $step['end']])
                ->sum('amount');

            $rows[] = [
                'label' => $step['label'],
                'paid' => $paid,
                'booked' => $booked,
                'collected' => $paymentsCollected,
                'count' => Order::whereBetween('created_at', [$step['start'], $step['end']])
                    ->where('payment_status', Order::PAYMENT_PAID)->count(),
            ];
        }

        return $rows;
    }

    private function salesTotals($from, $to): array
    {
        return [
            'paid' => (float) Order::where('payment_status', Order::PAYMENT_PAID)
                ->whereBetween('created_at', [$from, $to])->sum('total_amount'),
            'booked' => (float) Order::whereBetween('created_at', [$from, $to])->sum('total_amount'),
            'collected' => (float) Payment::where('status', Payment::STATUS_SUCCESS)
                ->whereBetween('paid_at', [$from, $to])->sum('amount'),
            'receivables' => (float) Order::whereNotIn('payment_status', [Order::PAYMENT_PAID, Order::PAYMENT_REFUNDED])
                ->selectRaw('COALESCE(SUM(CASE WHEN total_amount > paid_amount THEN total_amount - paid_amount ELSE 0 END), 0) as total')->value('total'),
        ];
    }

    /**
     * سفارش‌های ماهانه بر اساس وضعیت
     */
    private function orderRows(array $steps): array
    {
        $statuses = Order::STATUSES;
        $rows = [];
        foreach ($steps as $step) {
            $counts = Order::whereBetween('created_at', [$step['start'], $step['end']])
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status');

            $rows[] = [
                'label' => $step['label'],
                'total' => (int) $counts->sum(),
                'statuses' => collect($statuses)
                    ->map(fn ($label, $status) => ['key' => $status, 'label' => $label, 'count' => (int) ($counts[$status] ?? 0)])
                    ->values()->all(),
            ];
        }

        return $rows;
    }

    private function orderStatuses(): array
    {
        return collect(Order::STATUSES)
            ->map(fn ($label, $status) => [
                'key' => $status,
                'label' => $label,
                'count' => Order::where('status', $status)->count(),
            ])
            ->values()->all();
    }

    /**
     * محصولات پرفروش بر اساس درآمد سفارش‌های پرداخت‌شده
     */
    private function productRows($from, $to): array
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.payment_status', Order::PAYMENT_PAID)
            ->whereBetween('orders.created_at', [$from, $to])
            ->select(
                'order_items.product_name_snapshot as name',
                'order_items.sku_snapshot as sku',
                DB::raw('SUM(order_items.quantity) as quantity'),
                DB::raw('SUM(order_items.line_total) as revenue'),
                DB::raw('COUNT(DISTINCT order_items.order_id) as orders_count')
            )
            ->groupBy('order_items.product_name_snapshot', 'order_items.sku_snapshot')
            ->orderByDesc('revenue')
            ->limit(15)
            ->get()
            ->all();
    }

    /**
     * مشتریان جدید ماهانه + برچسب وضعیت
     */
    private function customerRows(array $steps): array
    {
        $rows = [];
        foreach ($steps as $step) {
            $rows[] = [
                'label' => $step['label'],
                'new' => Customer::whereBetween('created_at', [$step['start'], $step['end']])->count(),
                'withOrders' => Customer::whereBetween('created_at', [$step['start'], $step['end']])
                    ->whereHas('orders')->count(),
            ];
        }

        return $rows;
    }

    private function topCustomers()
    {
        return Customer::query()
            ->select('customers.*', DB::raw('COALESCE(SUM(orders.total_amount), 0) as purchases_sum'), DB::raw('COUNT(orders.id) as orders_count'))
            ->leftJoin('orders', 'orders.customer_id', '=', 'customers.id')
            ->groupBy('customers.id')
            ->orderByDesc('purchases_sum')
            ->limit(10)
            ->get();
    }

    private function leadSummary(array $steps): array
    {
        $rows = [];
        foreach ($steps as $step) {
            $counts = Lead::whereBetween('created_at', [$step['start'], $step['end']])
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status');

            $rows[] = [
                'label' => $step['label'],
                'total' => (int) $counts->sum(),
                'converted' => (int) ($counts[Lead::STATUS_CONVERTED] ?? 0),
                'lost' => (int) ($counts[Lead::STATUS_LOST] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * عملکرد کارشناسان فروش
     */
    private function staffRows()
    {
        return User::whereHas('roles', fn ($q) => $q->where('role_type', '!=', 'user'))
            ->withCount(['assignedLeads', 'assignedCustomers', 'assignedOrders'])
            ->with(['assignedOrders' => fn ($q) => $q->where('payment_status', Order::PAYMENT_PAID)
                ->select('id', 'assigned_user_id', 'total_amount')])
            ->get()
            ->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'roles' => $user->getAllRoles()->pluck('role_name')->implode('، '),
                    'leads' => $user->assigned_leads_count,
                    'customers' => $user->assigned_customers_count,
                    'orders' => $user->assigned_orders_count,
                    'paidSales' => (float) $user->assignedOrders->sum('total_amount'),
                ];
            })
            ->sortByDesc('paidSales')
            ->values();
    }
}
