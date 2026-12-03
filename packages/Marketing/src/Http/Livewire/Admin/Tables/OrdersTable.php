<?php

namespace Packages\Marketing\Http\Livewire\Admin\Tables;

use App\Helpers\FormatHelper;
use Packages\Marketing\Models\MarketerOrder;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class OrdersTable extends PowerGridComponent
{
    public string $tableName = 'admin-marketer-orders-table';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
        'status' => '',
    ];

    public function datasource()
    {
        return MarketerOrder::query()
            ->with(['customer', 'product', 'marketer'])
            ->when($this->filters['status'] ?? null, fn ($q) => $q->where('status', $this->filters['status']))
            ->when($this->filters['search'] ?? null, function ($query) {
                $term = '%'.$this->filters['search'].'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('order_number', 'like', $term)
                        ->orWhereHas('marketer', fn ($m) => $m->where('phone', 'like', $term)->orWhere('name', 'like', $term))
                        ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', $term));
                });
            });
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('order_number')
            ->add('marketer_label', fn (MarketerOrder $order) => e($order->marketer?->phone ?? '—'))
            ->add('customer_label', fn (MarketerOrder $order) => e($order->customer?->full_name ?? '—'))
            ->add('product_label', fn (MarketerOrder $order) => e($order->product?->name ?? '—'))
            ->add('status_label', function (MarketerOrder $order) {
                return "<span class='badge-kp badge-kp-info'>".e($order->statusLabel()).'</span>';
            })
            ->add('amount_label', fn (MarketerOrder $order) => FormatHelper::faMoney($order->final_amount));
    }

    public function columns(): array
    {
        return [
            Column::make('شماره', 'order_number')->sortable(),
            Column::make('بازاریاب', 'marketer_label'),
            Column::make('مذاکره', 'customer_label'),
            Column::make('محصول', 'product_label'),
            Column::make('وضعیت', 'status_label'),
            Column::make('مبلغ', 'amount_label'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        return [
            Button::add('review')
                ->slot('<i class="fas fa-search"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-sky-100 text-sky-600 hover:bg-sky-200')
                ->route('admin.marketer.orders.show', ['order' => $row->id]),
        ];
    }

    public function setUp(): array
    {
        return [
            PowerGrid::footer()->showPerPage()->showRecordCount(),
            PowerGrid::responsive()->fixedColumns('action', Responsive::ACTIONS_COLUMN_NAME),
        ];
    }
}
