<?php

namespace Packages\Marketing\Http\Livewire\Admin\Tables;

use Packages\Customers\Models\Customer;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class CustomersTable extends PowerGridComponent
{
    public string $tableName = 'admin-marketer-customers-table';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
    ];

    public function datasource()
    {
        return Customer::query()
            ->with(['marketer', 'interestedProduct'])
            ->whereNotNull('marketer_user_id')
            ->when($this->filters['search'] ?? null, function ($query) {
                $term = '%'.$this->filters['search'].'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('full_name', 'like', $term)
                        ->orWhere('mobile', 'like', $term)
                        ->orWhere('company_name', 'like', $term);
                });
            });
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('full_name')
            ->add('mobile_label', fn (Customer $c) => e($c->maskedMobile() ?? '—'))
            ->add('product_label', fn (Customer $c) => e($c->interestedProduct?->name ?? '—'))
            ->add('marketer_label', function (Customer $c) {
                return e(trim(($c->marketer?->name ?? '').' '.($c->marketer?->last_name ?? '')) ?: '—');
            })
            ->add('status_label', fn (Customer $c) => e($c->negotiationStatusLabel()));
    }

    public function columns(): array
    {
        return [
            Column::make('مذاکره', 'full_name')->sortable(),
            Column::make('موبایل', 'mobile_label'),
            Column::make('نرم‌افزار', 'product_label'),
            Column::make('بازاریاب', 'marketer_label'),
            Column::make('وضعیت', 'status_label'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        return [
            Button::add('transfer')
                ->slot('<i class="fas fa-exchange-alt"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-amber-100 text-amber-600 hover:bg-amber-200')
                ->dispatch('openMarketerTransfer', ['customerId' => $row->id]),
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
