<?php

namespace Packages\Marketing\Http\Livewire\Panel\Tables;

use App\Helpers\FormatHelper;
use App\Models\WalletTransaction;
use App\Services\Wallet\WalletService;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class TransactionsTable extends PowerGridComponent
{
    public string $tableName = 'marketer-transactions-table';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
        'type' => '',
    ];

    public function datasource()
    {
        $wallet = app(WalletService::class)->getOrCreateFor(auth()->user());

        return WalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->when($this->filters['type'] ?? null, fn ($q) => $q->where('type', $this->filters['type']))
            ->when($this->filters['search'] ?? null, function ($query) {
                $term = '%'.$this->filters['search'].'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('description', 'like', $term)
                        ->orWhere('uuid', 'like', $term);
                });
            });
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('type')
            ->add('amount_label', function (WalletTransaction $row) {
                $sign = (float) $row->amount >= 0 ? '+' : '';

                return $sign.FormatHelper::faMoney($row->amount);
            })
            ->add('balance_label', fn (WalletTransaction $row) => FormatHelper::faMoney($row->balance_after ?? 0))
            ->add('description_label', fn (WalletTransaction $row) => e($row->description ?: '—'))
            ->add('created_label', fn (WalletTransaction $row) => FormatHelper::faDateTime($row->created_at));
    }

    public function columns(): array
    {
        return [
            Column::make('نوع', 'type')->sortable(),
            Column::make('مبلغ', 'amount_label'),
            Column::make('مانده', 'balance_label'),
            Column::make('توضیح', 'description_label'),
            Column::make('تاریخ', 'created_label'),
        ];
    }

    public function setUp(): array
    {
        return [
            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount(),
            PowerGrid::responsive()
                ->fixedColumns('type', Responsive::ACTIONS_COLUMN_NAME),
        ];
    }
}
