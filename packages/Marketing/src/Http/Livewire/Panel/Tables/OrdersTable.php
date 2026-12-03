<?php

namespace Packages\Marketing\Http\Livewire\Panel\Tables;

use App\Helpers\FormatHelper;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Services\MarketerOrderService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class OrdersTable extends PowerGridComponent
{
    public string $tableName = 'marketer-orders-table';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
        'status' => '',
    ];

    public bool $deferLoading = true;

    public function datasource()
    {
        return MarketerOrder::query()
            ->where('marketer_user_id', auth()->id())
            ->with(['customer', 'product', 'company', 'negotiation'])
            ->when($this->filters['status'] ?? null, fn ($q) => $q->where('status', $this->filters['status']))
            ->when($this->filters['search'] ?? null, function ($query) {
                $term = '%'.$this->filters['search'].'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('order_number', 'like', $term)
                        ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', $term))
                        ->orWhereHas('company', fn ($c) => $c->where('name', 'like', $term));
                });
            });
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('order_number')
            ->add('customer_label', fn (MarketerOrder $order) => e($order->customer?->full_name ?? '—'))
            ->add('company_label', fn (MarketerOrder $order) => e($order->company?->name ?? '—'))
            ->add('product_label', fn (MarketerOrder $order) => e($order->product?->name ?? '—'))
            ->add('status_label', function (MarketerOrder $order) {
                $map = [
                    MarketerOrder::STATUS_DRAFT => 'badge-kp-neutral',
                    MarketerOrder::STATUS_SUBMITTED => 'badge-kp-info',
                    MarketerOrder::STATUS_UNDER_REVIEW => 'badge-kp-warning',
                    MarketerOrder::STATUS_APPROVED => 'badge-kp-success',
                    MarketerOrder::STATUS_REJECTED => 'badge-kp-danger',
                    MarketerOrder::STATUS_CANCELLED => 'badge-kp-neutral',
                ];
                $class = $map[$order->status] ?? 'badge-kp-neutral';

                return "<span class='badge-kp {$class}'>".e($order->statusLabel()).'</span>';
            })
            ->add('amount_label', fn (MarketerOrder $order) => FormatHelper::faMoney($order->final_amount))
            ->add('created_label', fn (MarketerOrder $order) => FormatHelper::faDateTime($order->created_at));
    }

    public function columns(): array
    {
        return [
            Column::make('شماره', 'order_number')->sortable(),
            Column::make('مشتری', 'customer_label'),
            Column::make('شرکت', 'company_label'),
            Column::make('محصول', 'product_label'),
            Column::make('وضعیت', 'status_label'),
            Column::make('مبلغ', 'amount_label'),
            Column::make('تاریخ', 'created_label'),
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
                ->route('marketer.orders.show', ['order' => $row->id]),
        ];

        if ($row->canMarketerModify()) {
            $actions[] = Button::add('edit')
                ->slot('<i class="fas fa-pen"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-amber-100 text-amber-600 hover:bg-amber-200')
                ->tooltip('ویرایش')
                ->route('marketer.orders.edit', ['order' => $row->id]);
        }

        if ($row->status === MarketerOrder::STATUS_DRAFT) {
            $actions[] = Button::add('submit')
                ->slot('<i class="fas fa-paper-plane"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 hover:bg-emerald-200')
                ->tooltip('ارسال نهایی')
                ->confirm('سفارش برای بررسی مدیر ارسال شود؟ پس از ارسال امکان ویرایش ندارید.')
                ->dispatch('submitMarketerOrder', ['orderId' => $row->id]);
        }

        return $actions;
    }

    #[On('submitMarketerOrder')]
    public function submitMarketerOrder(int $orderId, MarketerOrderService $orders): void
    {
        $order = MarketerOrder::query()
            ->where('marketer_user_id', auth()->id())
            ->findOrFail($orderId);

        try {
            $orders->submit($order, auth()->user());
            $this->dispatch('notify', type: 'success', message: 'سفارش برای بررسی ارسال شد.');
            $this->dispatch('pg:eventRefresh-'.$this->tableName);
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'ارسال ناموفق بود.');
        }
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
