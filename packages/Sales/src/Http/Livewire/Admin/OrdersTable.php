<?php

namespace Packages\Sales\Http\Livewire\Admin;

use App\Helpers\FormatHelper;
use Packages\Sales\Models\Order;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class OrdersTable extends PowerGridComponent
{
    public string $tableName = 'orders-table';

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
        'status' => '',
        'payment_status' => '',
        'customer' => '',
    ];

    public function datasource()
    {
        return Order::query()
            ->with(['customer', 'assignedUser'])
            ->when($this->filters['search'], function ($query) {
                $search = $this->filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', "%{$search}%"));
                });
            })
            ->when($this->filters['status'], fn ($q) => $q->where('status', $this->filters['status']))
            ->when($this->filters['payment_status'], fn ($q) => $q->where('payment_status', $this->filters['payment_status']))
            ->when($this->filters['customer'], fn ($q) => $q->where('customer_id', $this->filters['customer']));
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('order_number')
            ->add('customer_full_name', function ($order) {
                return $order->customer?->full_name ?? '—';
            })
            // Display fields keep their own names: writing a number_format
            // string onto a decimal-cast model attribute breaks the cast.
            ->add('total_display', function ($order) {
                return FormatHelper::faNumber($order->total_amount);
            })
            ->add('paid_display', function ($order) {
                return FormatHelper::faNumber($order->paid_amount);
            })
            ->add('created_at_display', function ($order) {
                return FormatHelper::faDateTime($order->created_at);
            })
            ->add('payment_status_label', function ($order) {
                $map = [
                    'unpaid' => ['نپرداخت شده', 'badge-kp-warning', 'fa-hourglass-half'],
                    'processing' => ['در حال پردازش', 'badge-kp-info', 'fa-spinner'],
                    'paid' => ['پرداخت شده', 'badge-kp-success', 'fa-circle-check'],
                    'failed' => ['ناموفق', 'badge-kp-danger', 'fa-circle-xmark'],
                    'refunded' => ['بازپرداخت شده', 'badge-kp-neutral', 'fa-rotate-left'],
                ];
                $p = $map[$order->payment_status] ?? ['نامشخص', 'badge-kp-neutral', 'fa-circle-question'];

                return "<span class='badge-kp {$p[1]}'><i class='fa-solid {$p[2]}' style='font-size:9px'></i> {$p[0]}</span>";
            })
            ->add('status_label', function ($order) {
                $map = [
                    'pending_payment' => ['در انتظار پرداخت', 'badge-kp-warning', 'fa-hourglass-half'],
                    'payment_processing' => ['در حال پردازش', 'badge-kp-info', 'fa-spinner'],
                    'paid' => ['پرداخت شده', 'badge-kp-success', 'fa-circle-check'],
                    'processing' => ['در حال پردازش', 'badge-kp-info', 'fa-spinner'],
                    'completed' => ['تکمیل شده', 'badge-kp-success', 'fa-circle-check'],
                    'cancelled' => ['لغو شده', 'badge-kp-danger', 'fa-ban'],
                    'refunded' => ['بازپرداخت شده', 'badge-kp-neutral', 'fa-rotate-left'],
                ];
                $s = $map[$order->status] ?? ['نامشخص', 'badge-kp-neutral', 'fa-circle-question'];

                return "<span class='badge-kp {$s[1]}'><i class='fa-solid {$s[2]}' style='font-size:9px'></i> {$s[0]}</span>";
            });
    }

    public function columns(): array
    {
        return [
            Column::make('شماره سفارش', 'order_number')->sortable(),
            Column::make('مشتری', 'customer_full_name'),
            Column::make('تاریخ', 'created_at_display')->sortable(),
            Column::make('مبلغ کل', 'total_display'),
            Column::make('پرداخت شده', 'paid_display'),
            Column::make('وضعیت پرداخت', 'payment_status_label'),
            Column::make('وضعیت سفارش', 'status_label'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        return [
            Button::add('view')
                ->slot('<i class="fas fa-eye"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-lg bg-[#E8F1EE] text-[#245F4F] hover:bg-[#DCE9E3]')
                ->route('admin.crm.orders.show', ['order' => $row->id]),

            Button::add('delete')
                ->slot('<i class="fas fa-trash"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-lg bg-[#FAE9E7] text-[#AD443C] hover:bg-[#F5DCD9]')
                ->confirm('آیا از حذف این سفارش مطمئن هستید؟')
                ->dispatch('deleteOrder', ['orderId' => $row->id]),
        ];
    }

    public function setUp(): array
    {
        return [
            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount(),
            PowerGrid::responsive()
                ->fixedColumns('action', Responsive::ACTIONS_COLUMN_NAME),
        ];
    }
}
