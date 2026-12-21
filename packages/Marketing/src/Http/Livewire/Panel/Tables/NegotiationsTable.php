<?php

namespace Packages\Marketing\Http\Livewire\Panel\Tables;

use App\Helpers\FormatHelper;
use Packages\Marketing\Models\MarketerNegotiation;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class NegotiationsTable extends PowerGridComponent
{
    public string $tableName = 'marketer-negotiations-table';

    public string $sortField = 'updated_at';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
        'negotiation' => '',
    ];

    public function datasource()
    {
        return MarketerNegotiation::query()
            ->where('marketer_user_id', auth()->id())
            ->with(['customer', 'companies', 'interestedProduct', 'orders'])
            ->withCount(['orders'])
            ->when($this->filters['search'] ?? null, function ($query) {
                $search = $this->filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->whereHas('customer', function ($c) use ($search) {
                        $c->where('full_name', 'like', "%{$search}%")
                            ->orWhere('company_name', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%");
                    })->orWhereHas('companies', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($this->filters['negotiation'] ?? null, fn ($q) => $q->where('status', $this->filters['negotiation']));
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('name_label', function (MarketerNegotiation $row) {
                $customer = $row->customer;
                $html = e($customer?->full_name ?? '—');
                if ($customer?->mobile) {
                    $html .= '<br><small class="text-slate-500" dir="ltr">'.e($customer->maskedMobile() ?? '').'</small>';
                }

                return $html;
            })
            ->add('companies_label', function (MarketerNegotiation $row) {
                $names = $row->companies
                    ->pluck('name')
                    ->filter(fn ($name) => filled($name))
                    ->values();

                if ($names->isEmpty()) {
                    return '—';
                }

                return $names->map(fn ($name) => e($name))->implode('<br>');
            })
            ->add('orders_count_label', fn (MarketerNegotiation $row) => FormatHelper::faNum($row->orders_count ?? 0))
            ->add('status_label', function (MarketerNegotiation $row) {
                return "<span class='badge-kp badge-kp-info'>".e($row->statusLabel()).'</span>';
            })
            ->add('probability_label', function (MarketerNegotiation $row) {
                return $row->purchase_probability !== null
                    ? FormatHelper::faNum($row->purchase_probability).'٪'
                    : '—';
            })
            ->add('updated_label', fn (MarketerNegotiation $row) => FormatHelper::faDateTime($row->updated_at));
    }

    public function columns(): array
    {
        return [
            Column::make('مشتری', 'name_label'),
            Column::make('شرکت', 'companies_label'),
            Column::make('سفارش‌ها', 'orders_count_label'),
            Column::make('وضعیت', 'status_label'),
            Column::make('احتمال خرید', 'probability_label'),
            Column::make('به‌روزرسانی', 'updated_label')->sortable(),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        $actions = [
            Button::add('view')
                ->slot('<i class="fas fa-eye"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-sky-100 text-sky-600 hover:bg-sky-200')
                ->tooltip('مشاهده')
                ->route('marketer.negotiations.show', ['negotiation' => $row->id]),
        ];

        if ($row->canMarketerEdit()) {
            $actions[] = Button::add('edit')
                ->slot('<i class="fas fa-pen"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-amber-100 text-amber-600 hover:bg-amber-200')
                ->tooltip('ویرایش')
                ->dispatch('openNegotiationForm', ['negotiationId' => $row->id]);
        }

        $order = $row->latestOrder();
        if (! $order) {
            $actions[] = Button::add('order')
                ->slot('<i class="fas fa-file-invoice"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 hover:bg-emerald-200')
                ->tooltip('ثبت سفارش')
                ->route('marketer.orders.create', ['negotiation' => $row->id]);
        } elseif ($order->canMarketerModify()) {
            $actions[] = Button::add('order')
                ->slot('<i class="fas fa-file-invoice"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 hover:bg-emerald-200')
                ->tooltip('ادامه سفارش')
                ->route('marketer.orders.edit', ['order' => $order->id]);
        }

        return $actions;
    }

    public function setUp(): array
    {
        return [
            PowerGrid::footer()->showPerPage()->showRecordCount(),
            PowerGrid::responsive()->fixedColumns('action', Responsive::ACTIONS_COLUMN_NAME),
        ];
    }
}
