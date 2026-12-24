<?php

namespace Packages\Nfc\Http\Livewire\Admin\Tables;

use App\Helpers\FormatHelper;
use Packages\Nfc\Models\NfcPayment;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class TransactionsTable extends PowerGridComponent
{
    public string $tableName = 'nfc-transactions-table';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    /** @var array<string, string> */
    public array $filters = [];

    public function datasource()
    {
        return NfcPayment::query()
            ->when($this->filters['card_id'] ?? null, fn ($q, $v) => $q->where('nfc_card_id', $v))
            ->when($this->filters['owner'] ?? null, fn ($q, $v) => $q->where('owner_name', 'like', '%'.$v.'%'))
            ->when($this->filters['payer'] ?? null, fn ($q, $v) => $q->where('payer_name', 'like', '%'.$v.'%'))
            ->when($this->filters['mobile'] ?? null, fn ($q, $v) => $q->where('payer_mobile', 'like', '%'.$v.'%'))
            ->when($this->filters['tracking'] ?? null, fn ($q, $v) => $q->where('tracking_code', 'like', '%'.$v.'%'))
            ->when($this->filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($this->filters['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($this->filters['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($this->filters['min_amount'] ?? null, fn ($q, $v) => $q->where('amount', '>=', (int) $v))
            ->when($this->filters['max_amount'] ?? null, fn ($q, $v) => $q->where('amount', '<=', (int) $v));
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('transaction_reference')
            ->add('card_name')
            ->add('owner_name')
            ->add('payer_name')
            ->add('payer_mobile')
            ->add('amount_label', fn (NfcPayment $row) => FormatHelper::faMoney($row->amount))
            ->add('tracking_code')
            ->add('status_label', fn (NfcPayment $row) => $row->statusLabel())
            ->add('paid_label', fn (NfcPayment $row) => $row->paid_at ? fa_datetime($row->paid_at) : '—')
            ->add('sms_label', fn (NfcPayment $row) => e($row->smsStatusLabel($row->payer_sms_status).' / '.$row->smsStatusLabel($row->owner_sms_status)));
    }

    public function columns(): array
    {
        return [
            Column::make('شناسه', 'id')->sortable(),
            Column::make('مرجع', 'transaction_reference'),
            Column::make('کارت', 'card_name'),
            Column::make('دارنده', 'owner_name'),
            Column::make('پرداخت‌کننده', 'payer_name'),
            Column::make('موبایل', 'payer_mobile'),
            Column::make('مبلغ', 'amount_label'),
            Column::make('پیگیری', 'tracking_code'),
            Column::make('وضعیت', 'status_label'),
            Column::make('تاریخ پرداخت', 'paid_label'),
            Column::make('پیامک', 'sms_label'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        return [
            Button::add('show')
                ->slot('جزئیات')
                ->class('btn-kp-ghost btn-kp-sm')
                ->route('nfc.admin.transactions.show', ['payment' => $row->transaction_reference]),
            Button::add('receipt')
                ->slot('مشاهده رسید')
                ->class('btn-kp-primary btn-kp-sm')
                ->route('nfc.receipt', ['token' => $row->receipt_token], '_blank')
                ->can($row->isSuccessful() && filled($row->receipt_token)),
        ];
    }

    public function setUp(): array
    {
        return [
            PowerGrid::footer()->showPerPage()->showRecordCount(),
        ];
    }
}
