<?php

namespace Packages\Customers\Http\Livewire;

use App\Helpers\FormatHelper;
use Packages\Customers\Models\Lead;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class LeadsTable extends PowerGridComponent
{
    public string $tableName = 'leads-table';

    public string $sortField = 'updated_at';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
        'source' => '',
        'status' => '',
        'priority' => '',
        'assigned' => '',
        'product' => '',
    ];

    public function datasource()
    {
        return Lead::query()
            ->with(['assignedUser', 'product'])
            ->when($this->filters['search'] ?? null, function ($query) {
                $search = $this->filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('interested_service', 'like', "%{$search}%")
                        ->orWhere('internal_notes', 'like', "%{$search}%");
                });
            })
            ->when($this->filters['source'] ?? null, fn ($q) => $q->where('source', $this->filters['source']))
            ->when($this->filters['status'] ?? null, fn ($q) => $q->where('status', $this->filters['status']))
            ->when($this->filters['priority'] ?? null, fn ($q) => $q->where('priority', $this->filters['priority']))
            ->when($this->filters['assigned'] ?? null, fn ($q) => $q->where('assigned_user_id', $this->filters['assigned']))
            ->when($this->filters['product'] ?? null, fn ($q) => $q->where('product_id', $this->filters['product']));
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('full_name', function ($lead) {
                $company = $lead->company_name ? ' · '.$lead->company_name : '';

                return e($lead->full_name).e($company);
            })
            ->add('company_name')
            ->add('mobile')
            ->add('product_name', function ($lead) {
                $name = $lead->product?->name;
                if ($name) {
                    return e($name);
                }

                return e($lead->interested_service ?: '—');
            })
            ->add('created_label', function ($lead) {
                return FormatHelper::faDateTime($lead->created_at);
            })
            ->add('source_label', function ($lead) {
                return $lead->getSourceLabel();
            })
            ->add('status_label', function ($lead) {
                $map = [
                    'new' => ['جدید', 'badge-kp-info'],
                    'contacted' => ['تماس گرفته شده', 'badge-kp-info'],
                    'qualified' => ['تایید شده', 'badge-kp-success'],
                    'converted' => ['تبدیل شده', 'badge-kp-success'],
                    'lost' => ['مردود', 'badge-kp-danger'],
                ];
                $s = $map[$lead->status] ?? ['نامشخص', 'badge-kp-neutral'];

                return "<span class='badge-kp {$s[1]}'>{$s[0]}</span>";
            })
            ->add('priority_label', function ($lead) {
                $map = [
                    'low' => ['کم', 'badge-kp-neutral'],
                    'medium' => ['متوسط', 'badge-kp-info'],
                    'high' => ['بالا', 'badge-kp-warning'],
                    'urgent' => ['فوری', 'badge-kp-danger'],
                ];
                $p = $map[$lead->priority] ?? ['نامشخص', 'badge-kp-neutral'];

                return "<span class='badge-kp {$p[1]}'>{$p[0]}</span>";
            })
            ->add('follow_up_label', function ($lead) {
                return $lead->follow_up_date ? FormatHelper::faDate($lead->follow_up_date) : '—';
            })
            ->add('assigned_name', function ($lead) {
                return $lead->assignedUser?->name ?? '—';
            });
    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')->sortable(),
            Column::make('نام و شرکت', 'full_name'),
            Column::make('موبایل', 'mobile'),
            Column::make('محصول / علاقه', 'product_name'),
            Column::make('منبع', 'source_label'),
            Column::make('وضعیت پیگیری', 'status_label'),
            Column::make('اولویت', 'priority_label'),
            Column::make('تاریخ ثبت', 'created_label'),
            Column::make('تاریخ پیگیری', 'follow_up_label'),
            Column::make('نماینده', 'assigned_name'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        return [
            Button::add('edit')
                ->slot('<i class="fas fa-pen"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-amber-100 text-amber-600 hover:bg-amber-200')
                ->dispatch('openLeadForm', ['leadId' => $row->id]),

            Button::add('convert')
                ->slot('<i class="fas fa-exchange-alt"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 hover:bg-emerald-200')
                ->dispatch('openConvertModal', ['leadId' => $row->id]),

            Button::add('contacted')
                ->slot('<i class="fas fa-phone"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-sky-100 text-sky-600 hover:bg-sky-200')
                ->dispatch('leadStatusUpdate', ['leadId' => $row->id, 'status' => 'contacted']),

            Button::add('delete')
                ->slot('<i class="fas fa-trash"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-red-100 text-red-600 hover:bg-red-200')
                ->confirm('آیا از حذف این لید مطمئن هستید؟')
                ->dispatch('deleteLead', ['leadId' => $row->id]),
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