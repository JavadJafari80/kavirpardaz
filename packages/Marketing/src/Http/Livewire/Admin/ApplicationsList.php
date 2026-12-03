<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Marketing\Models\MarketerProfile;
use Livewire\Component;

class ApplicationsList extends Component
{
    public string $status = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function render()
    {
        return view('livewire.admin.marketer.applications-list', [
            'statuses' => MarketerProfile::STATUSES,
        ])->layout('admin.layouts.master');
    }
}
