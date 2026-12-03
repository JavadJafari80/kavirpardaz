<?php

namespace Packages\Marketing\Http\Livewire\Panel\Tables;

use App\Helpers\FormatHelper;
use Packages\Marketing\Models\MarketerPayoutRequest;
use Packages\Marketing\Services\MarketerPayoutService;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class PayoutsTable extends PowerGridComponent
{
    public string $tableName = 'marketer-payouts-table';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public function datasource()
    {
        return MarketerPayoutRequest::query()
            ->where('marketer_user_id', auth()->id());
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('request_number')
            ->add('amount_label', fn (MarketerPayoutRequest $row) => FormatHelper::faMoney($row->amount))
            ->add('status_label', function (MarketerPayoutRequest $row) {
                $map = [
                    MarketerPayoutRequest::STATUS_PENDING => 'badge-kp-warning',
                    MarketerPayoutRequest::STATUS_APPROVED => 'badge-kp-info',
                    MarketerPayoutRequest::STATUS_PAID => 'badge-kp-success',
                    MarketerPayoutRequest::STATUS_REJECTED => 'badge-kp-danger',
                    MarketerPayoutRequest::STATUS_CANCELLED => 'badge-kp-neutral',
                ];
                $class = $map[$row->status] ?? 'badge-kp-neutral';
                $label = e(MarketerPayoutRequest::STATUSES[$row->status] ?? $row->status);

                return "<span class='badge-kp {$class}'>{$label}</span>";
            })
            ->add('created_label', fn (MarketerPayoutRequest $row) => FormatHelper::faDateTime($row->created_at));
    }

    public function columns(): array
    {
        return [
            Column::make('شماره', 'request_number')->sortable(),
            Column::make('مبلغ', 'amount_label'),
            Column::make('وضعیت', 'status_label'),
            Column::make('تاریخ', 'created_label'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        if (! in_array($row->status, [MarketerPayoutRequest::STATUS_PENDING, MarketerPayoutRequest::STATUS_APPROVED], true)) {
            return [];
        }

        return [
            Button::add('cancel')
                ->slot('<i class="fas fa-ban"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-red-100 text-red-600 hover:bg-red-200')
                ->tooltip('لغو درخواست')
                ->confirm('درخواست لغو و مبلغ آزاد شود؟')
                ->dispatch('cancelMarketerPayout', ['requestId' => $row->id]),
        ];
    }

    #[On('cancelMarketerPayout')]
    public function cancelMarketerPayout(int $requestId, MarketerPayoutService $payouts): void
    {
        $request = MarketerPayoutRequest::query()
            ->where('marketer_user_id', auth()->id())
            ->findOrFail($requestId);

        $payouts->cancel($request, auth()->user(), 'لغو توسط بازاریاب');
        $this->dispatch('notify', type: 'success', message: 'درخواست تسویه لغو و مبلغ آزاد شد.');
        $this->dispatch('pg:eventRefresh-'.$this->tableName);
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
