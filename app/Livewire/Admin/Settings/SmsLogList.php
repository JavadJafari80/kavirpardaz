<?php

namespace App\Livewire\Admin\Settings;

use App\Models\SmsLog;
use Livewire\Component;
use Livewire\WithPagination;

class SmsLogList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $event_key = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'status' => ['except' => ''],
        'event_key' => ['except' => ''],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingEventKey(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'event_key']);
        $this->resetPage();
    }

    public function render()
    {
        $logs = SmsLog::query()
            ->with('pattern:id,title,event_key')
            ->when($this->search !== '', function ($q) {
                $q->where(function ($inner) {
                    $inner->where('mobile', 'like', '%'.$this->search.'%')
                        ->orWhere('provider_message_id', 'like', '%'.$this->search.'%')
                        ->orWhere('event_key', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->event_key !== '', fn ($q) => $q->where('event_key', $this->event_key))
            ->latest('id')
            ->paginate(20);

        $events = SmsLog::query()
            ->whereNotNull('event_key')
            ->distinct()
            ->orderBy('event_key')
            ->pluck('event_key');

        return view('livewire.admin.settings.sms-log-list', [
            'logs' => $logs,
            'events' => $events,
        ])->layout('admin.layouts.master');
    }
}
