<?php

namespace Packages\Marketing\Http\Livewire\Admin\Tables;

use Packages\Marketing\Models\MarketerProfile;
use Illuminate\Database\Eloquent\Builder;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class ApplicationsTable extends PowerGridComponent
{
    public string $tableName = 'admin-marketer-applications-table';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public string $statusFilter = '';

    public function datasource(): Builder
    {
        return MarketerProfile::query()
            ->with(['user', 'assignedAgent', 'reviewer'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter));
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('name_label', function (MarketerProfile $row) {
                return e(trim(($row->user?->name ?? '').' '.($row->user?->last_name ?? '')) ?: '—');
            })
            ->add('mobile_label', fn (MarketerProfile $row) => e($row->user?->phone ?? '—'))
            ->add('created_label', fn (MarketerProfile $row) => optional($row->created_at)->format('Y/m/d H:i') ?? '—')
            ->add('status_label', fn (MarketerProfile $row) => e($row->statusLabel()))
            ->add('agent_label', function (MarketerProfile $row) {
                return e(trim(($row->assignedAgent?->name ?? '').' '.($row->assignedAgent?->last_name ?? '')) ?: '—');
            })
            ->add('followup_label', fn (MarketerProfile $row) => optional($row->last_follow_up_at)->format('Y/m/d H:i') ?? '—')
            ->add('profile_complete_label', fn (MarketerProfile $row) => $row->isContractProfileComplete() ? 'کامل' : 'ناقص')
            ->add('contract_label', function (MarketerProfile $row) {
                if ($row->final_contract_accepted_at) {
                    return 'نهایی پذیرفته‌شده';
                }
                if ($row->general_contract_accepted_at || $row->terms_accepted) {
                    return 'عمومی پذیرفته‌شده';
                }

                return 'در انتظار پذیرش';
            });
    }

    public function columns(): array
    {
        return [
            Column::make('بازاریاب', 'name_label'),
            Column::make('موبایل', 'mobile_label'),
            Column::make('تاریخ درخواست', 'created_label'),
            Column::make('وضعیت', 'status_label'),
            Column::make('کارشناس', 'agent_label'),
            Column::make('آخرین پیگیری', 'followup_label'),
            Column::make('اطلاعات', 'profile_complete_label'),
            Column::make('قرارداد', 'contract_label'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        return [
            Button::add('show')
                ->slot('<i class="fas fa-eye"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200')
                ->route('admin.marketer.applications.show', ['profile' => $row->id]),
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
