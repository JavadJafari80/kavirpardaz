<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use Packages\Marketing\Models\Company;
use Packages\Customers\Models\Customer;
use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Marketing\Services\MarketerNegotiationService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Title('مذاکره‌ها | پنل بازاریاب')]
class CustomersIndex extends MarketerPage
{
    #[Url]
    public string $q = '';

    #[Url]
    public string $negotiation = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $first_name = '';

    public string $last_name = '';

    public string $mobile = '';

    public string $national_id = '';

    public string $address = '';

    public ?int $purchase_probability = null;

    public string $estimated_amount = '';

    public string $notes = '';

    public string $negotiation_date = '';

    public string $status = MarketerNegotiation::STATUS_NEW;

    /** @var array<int, array<string, mixed>> */
    public array $companies = [];

    /** @var array<int, int> */
    public array $selectedExistingCompanyIds = [];

    public function mount(): void
    {
        if ((int) request()->query('open', 0) === 1) {
            $this->openCreateForm();
        }
    }

    public function openCreateForm(): void
    {
        $this->resetForm();
        $this->negotiation_date = now()->toDateString();
        $this->status = MarketerNegotiation::STATUS_NEW;
        $this->companies = [$this->emptyCompanyRow()];
        $this->showForm = true;
    }

    #[On('openNegotiationForm')]
    public function openEditForm(int $negotiationId, MarketerNegotiationService $negotiations): void
    {
        $negotiation = MarketerNegotiation::query()->with(['customer', 'companies'])->findOrFail($negotiationId);
        $negotiations->assertOwns($negotiation, auth()->user());

        $this->editingId = $negotiation->id;
        $customer = $negotiation->customer;
        $this->first_name = (string) ($customer?->first_name ?? '');
        $this->last_name = (string) ($customer?->last_name ?? '');
        $this->mobile = (string) ($customer?->mobile ?? '');
        $this->national_id = (string) ($customer?->national_id ?? '');
        $this->address = (string) ($customer?->address ?? '');
        $this->purchase_probability = $negotiation->purchase_probability;
        $this->estimated_amount = $negotiation->estimated_amount !== null ? (string) $negotiation->estimated_amount : '';
        $this->notes = (string) ($negotiation->notes ?? '');
        $this->negotiation_date = optional($negotiation->negotiation_date)?->format('Y-m-d') ?? now()->toDateString();
        $this->status = (string) $negotiation->status;
        $this->selectedExistingCompanyIds = $negotiation->companies->pluck('id')->all();
        $this->companies = [];
        $this->showForm = true;
    }

    public function addCompanyRow(): void
    {
        $this->companies[] = $this->emptyCompanyRow();
    }

    public function removeCompanyRow(int $index): void
    {
        unset($this->companies[$index]);
        $this->companies = array_values($this->companies);
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetForm();
        $this->resetValidation();
    }

    public function save(MarketerNegotiationService $negotiations): void
    {
        $this->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'mobile' => 'nullable|string|max:15',
            'national_id' => 'nullable|string|max:20',
            'purchase_probability' => 'nullable|integer|min:0|max:100',
            'estimated_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:'.implode(',', array_keys(MarketerNegotiation::STATUSES)),
            'negotiation_date' => 'nullable|date',
            'companies.*.name' => 'nullable|string|max:200',
            'selectedExistingCompanyIds' => 'array',
        ], [
            'first_name.required' => 'نام مشتری الزامی است.',
        ]);

        $filledCompanies = collect($this->companies)
            ->filter(fn ($row) => filled($row['name'] ?? null))
            ->values()
            ->all();

        if ($filledCompanies === [] && $this->selectedExistingCompanyIds === []) {
            $this->addError('companies', 'حداقل یک شرکت اضافه یا انتخاب کنید.');

            return;
        }

        $customerPayload = [
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'mobile' => $this->mobile,
            'national_id' => $this->national_id ?: null,
            'address' => $this->address ?: null,
        ];

        $negotiationPayload = [
            'status' => $this->status,
            'purchase_probability' => $this->purchase_probability,
            'estimated_amount' => $this->estimated_amount !== '' ? $this->estimated_amount : null,
            'notes' => $this->notes ?: null,
            'negotiation_date' => $this->negotiation_date ?: null,
        ];

        try {
            if ($this->editingId) {
                $negotiation = MarketerNegotiation::query()->findOrFail($this->editingId);
                $negotiations->update(
                    $negotiation,
                    auth()->user(),
                    $negotiationPayload,
                    $customerPayload,
                    $filledCompanies,
                    $this->selectedExistingCompanyIds,
                    replaceCompanies: true,
                );
                session()->flash('success', 'مذاکره با موفقیت به‌روزرسانی شد.');
            } else {
                $negotiations->create(
                    auth()->user(),
                    $customerPayload,
                    $negotiationPayload,
                    $filledCompanies,
                    $this->selectedExistingCompanyIds,
                );
                session()->flash('success', 'مذاکره جدید ثبت شد.');
            }
        } catch (ValidationException $e) {
            throw $e;
        }

        $this->closeForm();
        $this->dispatch('pg:eventRefresh-marketer-negotiations-table');
    }

    protected function emptyCompanyRow(): array
    {
        return [
            'name' => '',
            'company_national_id' => '',
            'registration_code' => '',
            'economic_code' => '',
            'address' => '',
            'postal_code' => '',
            'phone' => '',
        ];
    }

    protected function resetForm(): void
    {
        $this->reset([
            'first_name',
            'last_name',
            'mobile',
            'national_id',
            'address',
            'purchase_probability',
            'estimated_amount',
            'notes',
            'negotiation_date',
            'companies',
            'selectedExistingCompanyIds',
        ]);
        $this->status = MarketerNegotiation::STATUS_NEW;
        $this->companies = [];
    }

    public function render(MarketerNegotiationService $negotiations)
    {
        return view('livewire.marketer.customers-index', [
            'filters' => [
                'search' => $this->q,
                'negotiation' => $this->negotiation,
            ],
            'negotiationStatuses' => MarketerNegotiation::STATUSES,
            'reusableCompanies' => $negotiations->reusableCompaniesFor(auth()->user()),
        ]);
    }
}
