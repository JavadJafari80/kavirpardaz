<?php

namespace App\Livewire\Admin\ActivityLogs;

use App\Helpers\FormatHelper;
use App\Models\ActivityLog;
use Livewire\Attributes\On;
use Morilog\Jalali\Jalalian;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class ActivityLogsTable extends PowerGridComponent
{
    public string $tableName = 'activity-logs-table';

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
        'action' => '',
        'module' => '',
        'userId' => '',
    ];

    #[On('activityLogsFiltersUpdated')]
    public function activityLogsFiltersUpdated(array $filters): void
    {
        $this->filters = $filters;
        $this->resetPage();
    }

    public function datasource()
    {
        return ActivityLog::query()
            ->with('user')
            ->when($this->filters['search'], fn ($q) => $q->where('description', 'like', '%'.$this->filters['search'].'%'))
            ->when($this->filters['action'], fn ($q) => $q->where('action', $this->filters['action']))
            ->when($this->filters['module'], fn ($q) => $q->where('module', $this->filters['module']))
            ->when($this->filters['userId'], fn ($q) => $q->where('user_id', $this->filters['userId']));
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('user_name', fn ($log) => $log->user?->name ?? 'سیستم')
            ->add('action_badge', function ($log) {
                $colors = [
                    'login' => 'bg-emerald-100 text-emerald-700',
                    'logout' => 'bg-slate-100 text-slate-700',
                    'create' => 'bg-sky-100 text-sky-700',
                    'update' => 'bg-amber-100 text-amber-700',
                    'delete' => 'bg-red-100 text-red-700',
                ];
                $class = $colors[$log->action] ?? 'bg-slate-100 text-slate-700';

                return '<span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-medium '.$class.'">'.e($log->action).'</span>';
            })
            ->add('module', fn ($log) => $log->module ?? '-')
            ->add('description')
            ->add('ip_address', fn ($log) => '<span class="text-xs text-slate-500">'.e($log->ip_address ?? '-').'</span>')
            ->add('created_at_formatted', fn ($log) => FormatHelper::faDateTime($log->created_at));
    }

    public function columns(): array
    {
        return [
            Column::make('#', 'id')->sortable(),
            Column::make('کاربر', 'user_name'),
            Column::make('عملیات', 'action_badge'),
            Column::make('ماژول', 'module'),
            Column::make('توضیحات', 'description'),
            Column::make('IP', 'ip_address'),
            Column::make('زمان', 'created_at_formatted')->sortable(),
        ];
    }

    public function setUp(): array
    {
        return [
            PowerGrid::footer()->showPerPage()->showRecordCount(),
            PowerGrid::responsive()->fixedColumns('id', Responsive::ACTIONS_COLUMN_NAME),
        ];
    }
}
