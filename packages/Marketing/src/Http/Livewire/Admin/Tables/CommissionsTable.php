<?php

namespace Packages\Marketing\Http\Livewire\Admin\Tables;

use App\Helpers\FormatHelper;
use Packages\Marketing\Models\MarketerCommission;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class CommissionsTable extends PowerGridComponent
{
    public string $tableName = 'admin-marketer-commissions-table';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public array $filters = [
        'status' => '',
        'search' => '',
    ];

    public function datasource()
    {
        return MarketerCommission::query()
            ->with(['marketer', 'order'])
            ->when($this->filters['status'] ?? null, fn ($q) => $q->where('status', $this->filters['status']))
            ->when($this->filters['search'] ?? null, function ($query) {
                $term = '%'.$this->filters['search'].'%';
                $query->whereHas('marketer', fn ($m) => $m->where('phone', 'like', $term)->orWhere('name', 'like', $term));
            });
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('marketer_label', fn (MarketerCommission $c) => e($c->marketer?->phone ?? '—'))
            ->add('order_label', fn (MarketerCommission $c) => e($c->order?->order_number ?? '—'))
            ->add('rate_label', fn (MarketerCommission $c) => FormatHelper::faNum($c->rate_percent).'٪')
            ->add('amount_label', fn (MarketerCommission $c) => FormatHelper::faMoney($c->commission_amount))
            ->add('status_label', function (MarketerCommission $c) {
                $label = $c->status === MarketerCommission::STATUS_CREDITED ? 'ثبت‌شده' : 'برگشت‌خورده';
                $class = $c->status === MarketerCommission::STATUS_CREDITED ? 'badge-kp-success' : 'badge-kp-danger';

                return "<span class='badge-kp {$class}'>{$label}</span>";
            });
    }

    public function columns(): array
    {
        return [
            Column::make('بازاریاب', 'marketer_label'),
            Column::make('سفارش', 'order_label'),
            Column::make('نرخ', 'rate_label'),
            Column::make('مبلغ', 'amount_label'),
            Column::make('وضعیت', 'status_label'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        if ($row->status !== MarketerCommission::STATUS_CREDITED) {
            return [];
        }

        return [
            Button::add('reverse')
                ->slot('<i class="fas fa-undo"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-red-100 text-red-600 hover:bg-red-200')
                ->dispatch('openCommissionReverse', ['commissionId' => $row->id]),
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
