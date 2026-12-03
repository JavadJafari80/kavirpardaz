<?php

namespace Packages\Customers\Http\Livewire;

use Packages\Customers\Models\Customer;
use Packages\Customers\Models\Lead;
use Packages\Catalog\Models\Product;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Validate;
use Livewire\Component;

class LeadList extends Component
{
    public $leads = [];

    public $lastPage = 1;

    public $search = '';

    public $sourceFilter = '';

    public $statusFilter = '';

    public $priorityFilter = '';

    public $assignedFilter = '';

    public $productFilter = '';

    public $sources = [];

    public $statuses = [];

    public $priorities = [];

    public $users = [];

    public $products = [];

    public array $filters = [
        'search' => '',
        'source' => '',
        'status' => '',
        'priority' => '',
        'assigned' => '',
        'product' => '',
    ];

    public bool $showForm = false;

    public ?int $editingId = null;

    public bool $showConvert = false;

    public ?int $convertLeadId = null;

    public string $convertType = Lead::CONVERSION_CUSTOMER;

    #[Validate('required|string|max:200')]
    public $full_name = '';

    #[Validate('nullable|string|max:200')]
    public $company_name = '';

    #[Validate('nullable|string|max:20|regex:/^\+?[0-9\s\-()]+$/')]
    public $mobile = '';

    #[Validate('nullable|email|max:200')]
    public $email = '';

    #[Validate('nullable|string|max:20')]
    public $national_id = '';

    #[Validate('required|in:website,configurator,consultation,demo,manual')]
    public $source = Lead::SOURCE_MANUAL;

    #[Validate('required|in:new,contacted,qualified,converted,lost')]
    public $status = Lead::STATUS_NEW;

    #[Validate('required|in:low,medium,high,urgent')]
    public $priority = Lead::PRIORITY_MEDIUM;

    #[Validate('nullable|exists:users,id')]
    public $assigned_user_id = null;

    #[Validate('nullable|exists:products,id')]
    public $product_id = null;

    #[Validate('nullable|string|max:200')]
    public $interested_service = '';

    #[Validate('nullable|numeric|min:0')]
    public $estimated_value = 0;

    #[Validate('nullable|date')]
    public $follow_up_date = '';

    #[Validate('nullable|string')]
    public $internal_notes = '';

    public function mount(): void
    {
        $this->sources = Lead::SOURCES;
        $this->statuses = Lead::STATUSES;
        $this->priorities = Lead::PRIORITIES;
        $this->users = \App\Models\User::orderBy('name')->get();
        $this->products = Product::active()->orderBy('name')->get();
        $this->filters = [
            'search' => $this->search,
            'source' => $this->sourceFilter,
            'status' => $this->statusFilter,
            'priority' => $this->priorityFilter,
            'assigned' => $this->assignedFilter,
            'product' => $this->productFilter,
        ];
        $this->loadLeads();
    }

    public function loadLeads(): void
    {
        $this->filters = [
            'search' => $this->search,
            'source' => $this->sourceFilter,
            'status' => $this->statusFilter,
            'priority' => $this->priorityFilter,
            'assigned' => $this->assignedFilter,
            'product' => $this->productFilter,
        ];

        $query = Lead::with(['assignedUser', 'product', 'convertedCustomer', 'convertedQuote'])
            ->when($this->search, fn ($q) => $q->where(function ($query) {
                $query->where('full_name', 'like', "%{$this->search}%")
                    ->orWhere('company_name', 'like', "%{$this->search}%")
                    ->orWhere('mobile', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%")
                    ->orWhere('interested_service', 'like', "%{$this->search}%");
            }))
            ->when($this->sourceFilter, fn ($q) => $q->where('source', $this->sourceFilter))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->priorityFilter, fn ($q) => $q->where('priority', $this->priorityFilter))
            ->when($this->assignedFilter, fn ($q) => $q->where('assigned_user_id', $this->assignedFilter))
            ->when($this->productFilter, fn ($q) => $q->where('product_id', $this->productFilter))
            ->orderByDesc('updated_at');

        $perPage = 15;
        $page = request()->get('page', 1);
        $results = $query->paginate($perPage, ['*'], 'page', $page);

        $this->leads = $results->items();
        $this->lastPage = $results->lastPage();
    }

    public function updatedSearch(): void
    {
        $this->filters['search'] = $this->search;
        $this->loadLeads();
    }

    public function updatedSourceFilter(): void
    {
        $this->filters['source'] = $this->sourceFilter;
        $this->loadLeads();
    }

    public function updatedStatusFilter(): void
    {
        $this->filters['status'] = $this->statusFilter;
        $this->loadLeads();
    }

    public function updatedPriorityFilter(): void
    {
        $this->filters['priority'] = $this->priorityFilter;
        $this->loadLeads();
    }

    public function updatedAssignedFilter(): void
    {
        $this->filters['assigned'] = $this->assignedFilter;
        $this->loadLeads();
    }

    public function updatedProductFilter(): void
    {
        $this->filters['product'] = $this->productFilter;
        $this->loadLeads();
    }

    public function openForm(?int $leadId = null): void
    {
        $this->resetValidation();
        $this->editingId = $leadId;
        $this->full_name = '';
        $this->company_name = '';
        $this->mobile = '';
        $this->email = '';
        $this->national_id = '';
        $this->source = Lead::SOURCE_MANUAL;
        $this->status = Lead::STATUS_NEW;
        $this->priority = Lead::PRIORITY_MEDIUM;
        $this->assigned_user_id = null;
        $this->product_id = null;
        $this->interested_service = '';
        $this->estimated_value = 0;
        $this->follow_up_date = '';
        $this->internal_notes = '';
        $this->showForm = true;
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);

        if ($leadId) {
            $lead = Lead::findOrFail($leadId);
            $this->full_name = $lead->full_name;
            $this->company_name = $lead->company_name ?? '';
            $this->mobile = $lead->mobile ?? '';
            $this->email = $lead->email ?? '';
            $this->national_id = $lead->national_id ?? '';
            $this->source = $lead->source;
            $this->status = $lead->status;
            $this->priority = $lead->priority;
            $this->assigned_user_id = $lead->assigned_user_id;
            $this->product_id = $lead->product_id;
            $this->interested_service = $lead->interested_service ?? '';
            $this->estimated_value = (float) ($lead->estimated_value ?? 0);
            $this->follow_up_date = $lead->follow_up_date?->format('Y-m-d') ?? '';
            $this->internal_notes = $lead->internal_notes ?? '';
        }
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function save(): void
    {
        $this->validate();

        try {
            if ($this->editingId) {
                $lead = Lead::findOrFail($this->editingId);
                $lead->update($this->leadData());
                ActivityLogger::log('update', 'ویرایش لید: '.$this->full_name, 'crm', $lead);
                session()->flash('success', 'لید بروزرسانی شد.');
            } else {
                $lead = Lead::create($this->leadData());
                ActivityLogger::log('create', 'ایجاد لید: '.$this->full_name, 'crm', $lead);
                session()->flash('success', 'لید جدید ایجاد شد.');
            }

            $this->closeForm();
            $this->loadLeads();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره لید: '.$e->getMessage());
        }
    }

    private function leadData(): array
    {
        return [
            'full_name' => $this->full_name,
            'company_name' => $this->company_name ?: null,
            'mobile' => $this->mobile ?: null,
            'email' => $this->email ?: null,
            'national_id' => $this->national_id ?: null,
            'source' => $this->source,
            'status' => $this->status,
            'priority' => $this->priority,
            'assigned_user_id' => $this->assigned_user_id,
            'product_id' => $this->product_id,
            'interested_service' => $this->interested_service ?: null,
            'estimated_value' => $this->estimated_value,
            'follow_up_date' => $this->follow_up_date ?: null,
            'internal_notes' => $this->internal_notes ?: null,
        ];
    }

    public function openConvert(int $leadId): void
    {
        $lead = Lead::findOrFail($leadId);
        if (! $lead->isConvertible()) {
            session()->flash('error', 'این لید قابل تبدیل نیست.');

            return;
        }

        $this->convertLeadId = $leadId;
        $this->convertType = Lead::CONVERSION_CUSTOMER;
        $this->showConvert = true;
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeConvert(): void
    {
        $this->showConvert = false;
        $this->convertLeadId = null;
        $this->convertType = Lead::CONVERSION_CUSTOMER;
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function convert(): void
    {
        $lead = Lead::findOrFail($this->convertLeadId);

        if (! $lead->isConvertible()) {
            session()->flash('error', 'این لید قبلاً تبدیل شده یا قابل تبدیل نیست.');
            $this->closeConvert();

            return;
        }

        DB::transaction(function () use ($lead) {
            if ($this->convertType === Lead::CONVERSION_CUSTOMER) {
                $customer = Customer::create([
                    'full_name' => $lead->full_name,
                    'company_name' => $lead->company_name,
                    'mobile' => $lead->mobile,
                    'email' => $lead->email,
                    'national_id' => $lead->national_id,
                    'type' => $lead->company_name ? Customer::TYPE_COMPANY : Customer::TYPE_INDIVIDUAL,
                    'address' => null,
                    'assigned_user_id' => $lead->assigned_user_id,
                    'status' => Customer::STATUS_ACTIVE,
                    'notes' => $lead->internal_notes,
                ]);

                $lead->update([
                    'status' => Lead::STATUS_CONVERTED,
                    'converted_customer_id' => $customer->id,
                    'conversion_type' => Lead::CONVERSION_CUSTOMER,
                ]);

                ActivityLogger::log('convert', 'تبدیل لید به مشتری: '.$lead->full_name.' -> '.$customer->full_name, 'crm', $customer);
                session()->flash('success', 'لید با موفقیت به مشتری تبدیل شد.');
            } else {
                $quote = \Packages\Sales\Models\Quote::create([
                    'quote_number' => \Packages\Pricing\Services\PricingService::generateQuoteNumberPublic(),
                    'customer_name' => $lead->full_name,
                    'customer_phone' => $lead->mobile,
                    'customer_email' => $lead->email,
                    'status' => \Packages\Sales\Models\Quote::STATUS_DRAFT,
                    'subtotal' => '0.00',
                    'discount_amount' => '0.00',
                    'tax_amount' => '0.00',
                    'total_amount' => '0.00',
                    'created_by' => auth()->id(),
                ]);

                $lead->update([
                    'status' => Lead::STATUS_CONVERTED,
                    'converted_quote_id' => $quote->id,
                    'conversion_type' => Lead::CONVERSION_QUOTE,
                ]);

                ActivityLogger::log('convert', 'تبدیل لید به پیشنهاد قیمت: '.$lead->full_name.' -> '.$quote->quote_number, 'crm', $quote);
                session()->flash('success', 'لید با موفقیت به پیشنهاد قیمت تبدیل شد.');
            }
        });

        $this->closeConvert();
        $this->loadLeads();
    }

    public function updateStatus(int $leadId, string $newStatus): void
    {
        $lead = Lead::findOrFail($leadId);
        $lead->update(['status' => $newStatus]);
        ActivityLogger::log('update', 'تغییر وضعیت لید: '.$lead->full_name.' -> '.$newStatus, 'crm', $lead);
        session()->flash('success', 'وضعیت لید تغییر کرد.');
        $this->loadLeads();
    }

    public function destroy(int $leadId): void
    {
        $lead = Lead::findOrFail($leadId);
        $name = $lead->full_name;
        $lead->delete();
        ActivityLogger::log('delete', 'حذف لید: '.$name, 'crm');
        session()->flash('success', 'لید حذف شد.');
        $this->loadLeads();
    }

    public function render()
    {
        return view('livewire.admin.crm.lead-list', [
            'sources' => $this->sources,
            'statuses' => $this->statuses,
            'priorities' => $this->priorities,
            'users' => $this->users,
            'products' => $this->products,
            'filters' => $this->filters,
        ])->layout('admin.layouts.master');
    }

    public function openLeadForm(?int $leadId = null): void
    {
        $this->openForm($leadId);
    }

    public function openConvertModal(int $leadId): void
    {
        $this->openConvert($leadId);
    }

    public function deleteLead(int $leadId): void
    {
        $this->destroy($leadId);
    }

    public function leadStatusUpdate(int $leadId, string $status): void
    {
        $this->updateStatus($leadId, $status);
    }
}
