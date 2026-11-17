<?php

namespace App\Livewire\Admin\ActivityLogs;

use App\Models\ActivityLog;
use App\Models\User;
use Livewire\Component;

class ActivityLogList extends Component
{
    public $search = '';

    public $action = '';

    public $module = '';

    public $userId = '';

    public function mount(): void
    {
        $this->syncFilters();
    }

    public function updatedSearch(): void
    {
        $this->syncFilters();
    }

    public function updatedAction(): void
    {
        $this->syncFilters();
    }

    public function updatedModule(): void
    {
        $this->syncFilters();
    }

    public function updatedUserId(): void
    {
        $this->syncFilters();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'action', 'module', 'userId']);
        $this->syncFilters();
    }

    public function syncFilters(): void
    {
        $this->dispatch('activityLogsFiltersUpdated', [
            'search' => $this->search,
            'action' => $this->action,
            'module' => $this->module,
            'userId' => $this->userId,
        ]);
    }

    public function render()
    {
        return view('livewire.admin.activity-logs.activity-log-list', [
            'users' => User::orderBy('name')->get(['id', 'name']),
            'actions' => ActivityLog::query()->distinct()->orderBy('action')->pluck('action'),
            'modules' => ActivityLog::query()->distinct()->orderBy('module')->pluck('module'),
        ])->layout('admin.layouts.master');
    }
}
