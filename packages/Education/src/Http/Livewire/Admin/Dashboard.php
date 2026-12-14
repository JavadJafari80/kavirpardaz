<?php

namespace Packages\Education\Http\Livewire\Admin;

use Livewire\Component;
use Packages\Education\Http\Livewire\Concerns\GuardsEducationAdmin;
use Packages\Education\Services\EducationReportService;

class Dashboard extends Component
{
    use GuardsEducationAdmin;

    public function render(EducationReportService $reports)
    {
        return view('education::admin.dashboard', [
            'stats' => $reports->dashboard(),
        ])->layout('admin.layouts.master');
    }
}
