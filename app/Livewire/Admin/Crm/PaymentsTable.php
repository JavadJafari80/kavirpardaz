<?php

namespace App\Livewire\Admin\Crm;

use App\Helpers\FormatHelper;
use App\Models\Payment;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class PaymentsTable extends PowerGridComponent
{
    public string $tableName = 'payments-table';

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
        'status' => '',
        'gateway' => '',
    ];

    public function datasource()
    {
        return Payment::query()
            ->with(['order', 'customer'])
            ->when($this->filters['search'], function ($query) {
                $search = $this->filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('transaction_reference', 'like', "%{$search}%")
                        ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$search}%"));
                });
            })
            ->when($this->filters['status'], fn ($q) => $q->where('status', $this->filters['status']))
            ->when($this->filters['gateway'], fn ($q) => $q->where('gateway', $this->filters['gateway']));
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('transaction_reference')
            ->add('order_number', function ($payment) {
                return $payment->order?->order_number ?? '—';
            })
            ->add('customer_name', function ($payment) {
                return $payment->customer?->full_name ?? '—';
            })
            ->add('amount_display', function ($payment) {
                return FormatHelper::faNumber($payment->amount);
            })
            ->add('gateway', function ($payment) {
                return $payment->gateway === 'sadad' ? 'سادا' : $payment->gateway;
            })
            ->add('gateway_transaction_id', function ($payment) {
                return $payment->gateway_transaction_id ?? '—';
            })
            ->add('verify_note', function ($payment) {
                // The stored verification payload summary (error message or OK).
                if ($payment->status === 'success') {
                    return 'استعلام موفق';
                }

                $verify = $payment->verify_response;

                if (is_array($verify)) {
                    return $verify['message'] ?? ($verify['Description'] ?? '—');
                }

                return $payment->gateway_response && ! str_starts_with((string) $payment->gateway_response, '{') && ! str_starts_with((string) $payment->gateway_response, '[')
                    ? mb_substr((string) $payment->gateway_response, 0, 40)
                    : '—';
            })
            ->add('status_label', function ($payment) {
                $map = [
                    'pending' => ['در انتظار تایید', 'badge-kp-warning'],
                    'success' => ['موفق', 'badge-kp-success'],
                    'failed' => ['ناموفق', 'badge-kp-danger'],
                    'cancelled' => ['لغو شده', 'badge-kp-neutral'],
                    'refunded' => ['بازپرداخت شده', 'badge-kp-info'],
                ];
                $s = $map[$payment->status] ?? ['نامشخص', 'badge-kp-neutral'];

                return "<span class='badge-kp {$s[1]}'>{$s[0]}</span>";
            });
    }

    public function columns(): array
    {
        return [
            Column::make('شماره رهگیری', 'transaction_reference')->sortable(),
            Column::make('سفارش', 'order_number'),
            Column::make('مشتری', 'customer_name'),
            Column::make('مبلغ', 'amount_display'),
            Column::make('درگاه', 'gateway'),
            Column::make('شناسه تراکنش درگاه', 'gateway_transaction_id'),
            Column::make('نتیجه استعلام', 'verify_note'),
            Column::make('وضعیت', 'status_label'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        return [
            Button::add('view')
                ->slot('<i class="fas fa-eye"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-sky-100 text-sky-600 hover:bg-sky-200')
                ->route('admin.crm.orders.show', ['order' => $row->order_id]),
        ];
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
