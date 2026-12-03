<?php

namespace Packages\Marketing\Http\Livewire\Admin\Tables;

use App\Helpers\FormatHelper;
use Packages\Marketing\Models\MarketerPayoutRequest;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class PayoutsTable extends PowerGridComponent
{
    public string $tableName = 'admin-marketer-payouts-table';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public array $filters = [
        'status' => '',
        'search' => '',
    ];

    public function datasource()
    {
        return MarketerPayoutRequest::query()
            ->with('marketer')
            ->when($this->filters['status'] ?? null, fn ($q) => $q->where('status', $this->filters['status']))
            ->when($this->filters['search'] ?? null, function ($query) {
                $term = '%'.$this->filters['search'].'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('request_number', 'like', $term)
                        ->orWhereHas('marketer', fn ($m) => $m->where('phone', 'like', $term));
                });
            });
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('request_number')
            ->add('marketer_label', fn (MarketerPayoutRequest $row) => e($row->marketer?->phone ?? '—'))
            ->add('amount_label', fn (MarketerPayoutRequest $row) => FormatHelper::faMoney($row->amount))
            ->add('status_label', function (MarketerPayoutRequest $row) {
                $label = e(MarketerPayoutRequest::STATUSES[$row->status] ?? $row->status);

                return "<span class='badge-kp badge-kp-info'>{$label}</span>";
            })
            ->add('created_label', fn (MarketerPayoutRequest $row) => FormatHelper::faDateTime($row->created_at));
    }

    public function columns(): array
    {
        return [
            Column::make('شماره', 'request_number')->sortable(),
            Column::make('بازاریاب', 'marketer_label'),
            Column::make('مبلغ', 'amount_label'),
            Column::make('وضعیت', 'status_label'),
            Column::make('تاریخ', 'created_label'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        return [
            Button::add('manage')
                ->slot('<i class="fas fa-cog"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-sky-100 text-sky-600 hover:bg-sky-200')
                ->dispatch('openAdminPayoutActions', ['requestId' => $row->id]),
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
