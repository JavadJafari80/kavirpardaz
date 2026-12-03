<?php

namespace Packages\Customers\Http\Livewire;

use Packages\Customers\Models\Customer;
use App\Models\User;
use App\Services\ActivityLogger;
use Livewire\Attributes\Validate;
use Livewire\Component;

class CustomerList extends Component
{
    public $customers = [];

    public $lastPage = 1;

    public $search = '';

    public $typeFilter = '';

    public $statusFilter = '';

    public $assignedFilter = '';

    public $types = [];

    public $statuses = [];

    public $users = [];

    public array $filters = [
        'search' => '',
        'type' => '',
        'status' => '',
        'assigned' => '',
    ];

    public bool $showForm = false;

    public ?int $editingId = null;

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

    #[Validate('required|in:individual,company,business')]
    public $type = Customer::TYPE_INDIVIDUAL;

    #[Validate('nullable|string')]
    public $address = '';

    #[Validate('nullable|exists:users,id')]
    public $assigned_user_id = null;

    #[Validate('required|in:active,inactive,blocked')]
    public $status = Customer::STATUS_ACTIVE;

    #[Validate('nullable|string')]
    public $notes = '';

    public function mount(): void
    {
        $this->types = Customer::TYPES;
        $this->statuses = Customer::STATUSES;
        $this->users = User::orderBy('name')->get();
        $this->filters = [
            'search' => $this->search,
            'type' => $this->typeFilter,
            'status' => $this->statusFilter,
            'assigned' => $this->assignedFilter,
        ];
        $this->loadCustomers();

        if (request()->routeIs('admin.crm.customers.create')) {
            $this->openForm();
        }
    }

    public function loadCustomers(): void
    {
        $this->filters = [
            'search' => $this->search,
            'type' => $this->typeFilter,
            'status' => $this->statusFilter,
            'assigned' => $this->assignedFilter,
        ];

        $query = Customer::with(['assignedUser'])
            ->when($this->search, function ($q) {
                $term = trim($this->search);
                $digits = preg_replace('/\D+/', '', $term) ?: '';
                $q->where(function ($query) use ($term, $digits) {
                    $query->where('full_name', 'like', "%{$term}%")
                        ->orWhere('company_name', 'like', "%{$term}%")
                        ->orWhere('mobile', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");

                    if (strlen($digits) >= 8) {
                        $hash = \App\Services\Security\SensitiveIdentity::hash($digits);
                        $query->orWhere('national_id_hash', $hash)
                            ->orWhere('national_id', $digits);
                    }
                });
            })
            ->when($this->typeFilter, fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->assignedFilter, fn ($q) => $q->where('assigned_user_id', $this->assignedFilter))
            ->orderByDesc('updated_at');

        $perPage = 15;
        $page = request()->get('page', 1);
        $results = $query->paginate($perPage, ['*'], 'page', $page);

        $this->customers = $results->items();
        $this->lastPage = $results->lastPage();
    }

    public function updatedSearch(): void
    {
        $this->filters['search'] = $this->search;
        $this->loadCustomers();
    }

    public function updatedTypeFilter(): void
    {
        $this->filters['type'] = $this->typeFilter;
        $this->loadCustomers();
    }

    public function updatedStatusFilter(): void
    {
        $this->filters['status'] = $this->statusFilter;
        $this->loadCustomers();
    }

    public function updatedAssignedFilter(): void
    {
        $this->filters['assigned'] = $this->assignedFilter;
        $this->loadCustomers();
    }

    public function openForm(?int $customerId = null): void
    {
        $this->resetValidation();
        $this->editingId = $customerId;
        $this->full_name = '';
        $this->company_name = '';
        $this->mobile = '';
        $this->email = '';
        $this->national_id = '';
        $this->type = Customer::TYPE_INDIVIDUAL;
        $this->address = '';
        $this->assigned_user_id = null;
        $this->status = Customer::STATUS_ACTIVE;
        $this->notes = '';
        $this->showForm = true;
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);

        if ($customerId) {
            $customer = Customer::findOrFail($customerId);
            $this->full_name = $customer->full_name;
            $this->company_name = $customer->company_name ?? '';
            $this->mobile = $customer->mobile ?? '';
            $this->email = $customer->email ?? '';
            $this->national_id = $customer->national_id ?? '';
            $this->type = $customer->type;
            $this->address = $customer->address ?? '';
            $this->assigned_user_id = $customer->assigned_user_id;
            $this->status = $customer->status;
            $this->notes = $customer->notes ?? '';
        }
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function save(?Customer $customer = null): void
    {
        $this->validate();

        if ($this->editingId && $this->email) {
            $exists = Customer::where('email', $this->email)
                ->where('id', '!=', $this->editingId)
                ->whereNull('deleted_at')
                ->exists();
            if ($exists) {
                $this->addError('email', 'یک مشتری با این ایمیل قبلاً ثبت شده است.');

                return;
            }
        }

        if ($this->mobile) {
            $exists = Customer::where('mobile', $this->mobile)
                ->where('id', '!=', $this->editingId ?? 'NULL')
                ->whereNull('deleted_at')
                ->exists();
            if ($exists) {
                $this->addError('mobile', 'یک مشتری با این شماره همراه قبلاً ثبت شده است.');

                return;
            }
        }

        try {
            if ($this->editingId) {
                $customer = Customer::findOrFail($this->editingId);
                $customer->update([
                    'full_name' => $this->full_name,
                    'company_name' => $this->company_name ?: null,
                    'mobile' => $this->mobile ?: null,
                    'email' => $this->email ?: null,
                    'national_id' => $this->national_id ?: null,
                    'type' => $this->type,
                    'address' => $this->address ?: null,
                    'assigned_user_id' => $this->assigned_user_id,
                    'status' => $this->status,
                    'notes' => $this->notes ?: null,
                ]);
                ActivityLogger::log('update', 'ویرایش مشتری: '.$this->full_name, 'crm', $customer);
                session()->flash('success', 'مشتری بروزرسانی شد.');
            } else {
                $customer = Customer::create([
                    'full_name' => $this->full_name,
                    'company_name' => $this->company_name ?: null,
                    'mobile' => $this->mobile ?: null,
                    'email' => $this->email ?: null,
                    'national_id' => $this->national_id ?: null,
                    'type' => $this->type,
                    'address' => $this->address ?: null,
                    'assigned_user_id' => $this->assigned_user_id,
                    'status' => $this->status,
                    'notes' => $this->notes ?: null,
                ]);
                ActivityLogger::log('create', 'افزودن مشتری: '.$this->full_name, 'crm', $customer);
                session()->flash('success', 'مشتری جدید ایجاد شد.');
            }

            $this->closeForm();
            $this->loadCustomers();
        } catch (\Throwable $e) {
            session()->flash('error', 'خطا در ذخیره مشتری: '.$e->getMessage());
        }
    }

    public function toggleStatus(int $customerId): void
    {
        $customer = Customer::findOrFail($customerId);
        $newStatus = $customer->status === Customer::STATUS_ACTIVE ? Customer::STATUS_INACTIVE : Customer::STATUS_ACTIVE;
        $customer->update(['status' => $newStatus]);
        ActivityLogger::log('update', 'تغییر وضعیت مشتری: '.$customer->full_name.' -> '.$newStatus, 'crm', $customer);
        session()->flash('success', 'وضعیت مشتری تغییر کرد.');
        $this->loadCustomers();
    }

    public function destroy(int $customerId): void
    {
        $customer = Customer::findOrFail($customerId);
        $name = $customer->full_name;
        $customer->delete();
        ActivityLogger::log('delete', 'حذف مشتری: '.$name, 'crm');
        session()->flash('success', 'مشتری حذف شد.');
        $this->loadCustomers();
    }

    public function openCustomerDetail(int $customerId): void
    {
        $this->dispatch('navigate', url: route('admin.crm.customers.show', $customerId));
    }

    public function openCustomerForm(?int $customerId = null): void
    {
        $this->openForm($customerId);
    }

    public function toggleCustomerStatus(int $customerId): void
    {
        $this->toggleStatus($customerId);
    }

    public function deleteCustomer(int $customerId): void
    {
        $this->destroy($customerId);
    }

    public function render()
    {
        return view('livewire.admin.crm.customer-list', [
            'types' => $this->types,
            'statuses' => $this->statuses,
            'users' => $this->users,
            'filters' => $this->filters,
        ])->layout('admin.layouts.master');
    }
}
