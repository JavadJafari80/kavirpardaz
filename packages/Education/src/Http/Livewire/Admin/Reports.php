<?php

namespace Packages\Education\Http\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Packages\Education\Http\Livewire\Concerns\GuardsEducationAdmin;
use Packages\Education\Services\EducationReportService;

class Reports extends Component
{
    use GuardsEducationAdmin;
    use WithPagination;

    public string $from = '';

    public string $to = '';

    public string $status = '';

    public $userId = '';

    public string $section = 'orders';

    public function render(EducationReportService $reports)
    {
        $userId = $this->userId !== '' ? (int) $this->userId : null;
        $orders = $reports->salesQuery($this->from ?: null, $this->to ?: null, $this->status ?: null, $userId)
            ->paginate(20, pageName: 'ordersPage');
        $software = $reports->softwareGrantsQuery($this->from ?: null, $this->to ?: null, $userId)
            ->paginate(20, pageName: 'softwarePage');

        return view('education::admin.reports', [
            'orders' => $orders,
            'software' => $software,
            'revenue' => (clone $reports->salesQuery($this->from ?: null, $this->to ?: null, 'paid', $userId))->sum('total_amount'),
        ])->layout('admin.layouts.master');
    }
}
