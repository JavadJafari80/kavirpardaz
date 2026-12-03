<?php

namespace Packages\Customers\Http\Livewire;

use App\Helpers\FormatHelper;
use Packages\Customers\Models\Customer;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class CustomersTable extends PowerGridComponent
{
    public string $tableName = 'customers-table';

    public string $sortField = 'updated_at';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
        'type' => '',
        'status' => '',
        'assigned' => '',
    ];

    public function datasource()
    {
        return Customer::query()
            ->with(['assignedUser'])
            ->when($this->filters['search'], function ($query) {
                $search = $this->filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('national_id', 'like', "%{$search}%");
                });
            })
            ->when($this->filters['type'], fn ($q) => $q->where('type', $this->filters['type']))
            ->when($this->filters['status'], fn ($q) => $q->where('status', $this->filters['status']))
            ->when($this->filters['assigned'], fn ($q) => $q->where('assigned_user_id', $this->filters['assigned']));
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('full_name')
            ->add('company_name')
            ->add('mobile')
            ->add('email')
            ->add('national_id')
            ->add('type_label', function ($customer) {
                return $customer->getTypeLabel();
            })
            ->add('status_label', function ($customer) {
                $map = [
                    'active' => ['عالی', 'badge-kp-success'],
                    'inactive' => ['غیرعال', 'badge-kp-warning'],
                    'blocked' => ['مسدود', 'badge-kp-danger'],
                ];
                $s = $map[$customer->status] ?? ['نامشخص', 'badge-kp-neutral'];

                return "<span class='badge-kp {$s[1]}'>{$s[0]}</span>";
            })
            ->add('assigned_name', function ($customer) {
                return $customer->assignedUser?->name ?? '—';
            })
            ->add('total_spent', function ($customer) {
                return FormatHelper::faNumber($customer->orders()->where('payment_status', 'paid')->sum('total_amount'));
            });
    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')->sortable(),
            Column::make('نام و شرکت', 'full_name'),
            Column::make('موبایل', 'mobile'),
            Column::make('ایمیل', 'email'),
            Column::make('کد ملی', 'national_id'),
            Column::make('نوع', 'type_label'),
            Column::make('وضعیت', 'status_label'),
            Column::make('نماینده', 'assigned_name'),
            Column::make('سود خرید', 'total_spent'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        return [
            Button::add('view')
                ->slot('<i class="fas fa-eye"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-sky-100 text-sky-600 hover:bg-sky-200')
                ->dispatch('openCustomerDetail', ['customerId' => $row->id]),

            Button::add('edit')
                ->slot('<i class="fas fa-pen"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-amber-100 text-amber-600 hover:bg-amber-200')
                ->dispatch('openCustomerForm', ['customerId' => $row->id]),

            Button::add('toggle')
                ->slot('<i class="fas fa-toggle-on"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 hover:bg-emerald-200')
                ->dispatch('toggleCustomerStatus', ['customerId' => $row->id]),

            Button::add('delete')
                ->slot('<i class="fas fa-trash"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-red-100 text-red-600 hover:bg-red-200')
                ->confirm('آیا از حذف این مشتری مطمئن هستید؟')
                ->dispatch('deleteCustomer', ['customerId' => $row->id]),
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