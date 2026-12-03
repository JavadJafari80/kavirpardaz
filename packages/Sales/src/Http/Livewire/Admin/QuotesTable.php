<?php

namespace Packages\Sales\Http\Livewire\Admin;

use App\Helpers\FormatHelper;
use Packages\Sales\Models\Quote;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class QuotesTable extends PowerGridComponent
{
    public string $tableName = 'quotes-table';

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
        'status' => '',
        'customer' => '',
    ];

    public function datasource()
    {
        return Quote::query()
            ->with(['customer', 'creator'])
            ->when($this->filters['search'], function ($query) {
                $search = $this->filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('quote_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', "%{$search}%"));
                });
            })
            ->when($this->filters['status'], fn ($q) => $q->where('status', $this->filters['status']))
            ->when($this->filters['customer'], fn ($q) => $q->where('customer_id', $this->filters['customer']));
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('created_at_display', fn ($quote) => FormatHelper::faDateTime($quote->created_at))
            ->add('id')
            ->add('quote_number')
            ->add('customer_name')
            ->add('customer_phone')
            ->add('customer_full_name', function ($quote) {
                return $quote->customer?->full_name ?? '—';
            })
            ->add('status_label', function ($quote) {
                $map = [
                    'draft' => ['پیش‌نویس', 'badge-kp-neutral'],
                    'pending_approval' => ['در انتظار تایید', 'badge-kp-warning'],
                    'sent' => ['ارسال شده', 'badge-kp-info'],
                    'viewed' => ['مشاهده شده', 'badge-kp-info'],
                    'accepted' => ['پذیرفته شده', 'badge-kp-success'],
                    'rejected' => ['رد شده', 'badge-kp-danger'],
                    'expired' => ['منقضی شده', 'badge-kp-danger'],
                    'converted' => ['تبدیل به سفارش', 'badge-kp-success'],
                ];
                $s = $map[$quote->status] ?? ['نامشخص', 'badge-kp-neutral'];

                return "<span class='badge-kp {$s[1]}'>{$s[0]}</span>";
            })
            ->add('total_display', function ($quote) {
                return FormatHelper::faNumber($quote->total_amount);
            });
    }

    public function columns(): array
    {
        return [
            Column::make('شماره پیشنهاد', 'quote_number')->sortable(),
            Column::make('مشتری', 'customer_full_name'),
            Column::make('تاریخ صدور', 'created_at_display')->sortable(),
            Column::make('مبلغ کل', 'total_display'),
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
                ->route('admin.crm.quotes.show', ['quote' => $row->id]),

            Button::add('pdf')
                ->slot('<i class="fas fa-file-pdf"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-red-100 text-red-600 hover:bg-red-200')
                ->route('admin.crm.quotes.pdf', ['quote' => $row->id]),

            Button::add('delete')
                ->slot('<i class="fas fa-trash"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-red-100 text-red-600 hover:bg-red-200')
                ->confirm('آیا از حذف این پیشنهاد مطمئن هستید؟')
                ->dispatch('deleteQuote', ['quoteId' => $row->id]),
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