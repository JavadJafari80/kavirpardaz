<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Marketing\Services\MarketerNegotiationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Throwable;

#[Title('مذاکره‌ها | پنل بازاریاب')]
class CustomersIndex extends MarketerPage
{
    #[Url]
    public string $q = '';

    #[Url]
    public string $negotiation = '';

    public bool $showForm = false;

    public bool $saving = false;

    public ?int $editingId = null;

    public string $notice = '';

    public string $lockError = '';

    public string $first_name = '';

    public string $last_name = '';

    public string $mobile = '';

    public string $national_id = '';

    public string $address = '';

    public $purchase_probability = null;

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
        $this->notice = '';
        $this->lockError = '';
        $this->negotiation_date = now()->toDateString();
        $this->status = MarketerNegotiation::STATUS_NEW;
        $this->companies = [$this->emptyCompanyRow()];
        $this->showForm = true;
        $this->resetValidation();
    }

    #[On('openNegotiationForm')]
    public function openEditForm(int $negotiationId, MarketerNegotiationService $negotiations): void
    {
        $negotiation = MarketerNegotiation::query()->with(['customer', 'companies', 'orders'])->findOrFail($negotiationId);
        $negotiations->assertOwns($negotiation, auth()->user());

        if (! $negotiation->canMarketerEdit()) {
            $this->lockError = 'پس از ارسال سفارش برای مدیر، امکان ویرایش این مذاکره وجود ندارد.';

            return;
        }

        $this->lockError = '';
        $this->resetValidation();
        $this->notice = '';
        $this->editingId = $negotiation->id;
        $customer = $negotiation->customer;
        $this->first_name = (string) ($customer?->first_name ?? '');
        $this->last_name = (string) ($customer?->last_name ?? '');
        $this->mobile = (string) ($customer?->mobile ?? '');
        $this->national_id = (string) ($customer?->national_id ?? '');
        $this->address = (string) ($customer?->address ?? '');
        $this->purchase_probability = $negotiation->purchase_probability;
        $this->estimated_amount = $this->displayAmount($negotiation->estimated_amount);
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
        $this->saving = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function save(MarketerNegotiationService $negotiations): void
    {
        if ($this->saving) {
            $this->addError('form', 'ثبت مذاکره در حال انجام است. لطفاً چند لحظه صبر کنید.');

            return;
        }

        $this->saving = true;
        $this->notice = '';
        $lock = Cache::lock('marketer-negotiation-save:'.auth()->id(), 20);

        if (! $lock->get()) {
            $this->saving = false;
            $this->addError('form', 'ثبت مذاکره در حال انجام است. لطفاً چند لحظه صبر کنید.');

            return;
        }

        try {
            $this->normalizeFormValues();

            $this->validate([
                'first_name' => 'required|string|max:100',
                'last_name' => 'nullable|string|max:100',
                'mobile' => 'nullable|string|max:15',
                'national_id' => 'nullable|string|max:20',
                'purchase_probability' => 'nullable|integer|min:0|max:100',
                'estimated_amount' => 'nullable|numeric|min:0|max:9999999999999.99',
                'status' => 'required|in:'.implode(',', array_keys(MarketerNegotiation::STATUSES)),
                'negotiation_date' => 'required|date',
                'companies.*.name' => 'nullable|string|max:200',
                'selectedExistingCompanyIds' => 'array',
            ], [
                'first_name.required' => 'نام مشتری الزامی است.',
                'purchase_probability.integer' => 'احتمال خرید باید عدد صحیح باشد.',
                'purchase_probability.min' => 'احتمال خرید نمی‌تواند کمتر از ۰ باشد.',
                'purchase_probability.max' => 'احتمال خرید نمی‌تواند بیشتر از ۱۰۰ باشد.',
                'estimated_amount.numeric' => 'مبلغ احتمالی باید یک عدد معتبر باشد.',
                'estimated_amount.min' => 'مبلغ احتمالی نمی‌تواند منفی باشد.',
                'estimated_amount.max' => 'مبلغ احتمالی بیش از حد مجاز است.',
                'negotiation_date.required' => 'تاریخ مذاکره الزامی است.',
                'negotiation_date.date' => 'تاریخ مذاکره نامعتبر است.',
                'status.required' => 'وضعیت مذاکره الزامی است.',
                'status.in' => 'وضعیت مذاکره نامعتبر است.',
            ]);

            $filledCompanies = collect($this->companies)
                ->filter(fn ($row) => filled($row['name'] ?? null))
                ->values()
                ->all();

            if ($filledCompanies === [] && $this->selectedExistingCompanyIds === []) {
                $this->addError('companies', 'حداقل یک شرکت اضافه یا انتخاب کنید.');

                return;
            }

            $fingerprint = $this->submissionFingerprint();
            if (! $this->editingId && Cache::has('marketer-nego-idem:'.$fingerprint)) {
                $this->notice = 'مذاکره جدید ثبت شد.';
                $this->closeForm();
                $this->dispatch('pg:eventRefresh-marketer-negotiations-table');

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
                'negotiation_date' => $this->negotiation_date,
            ];

            if ($this->editingId) {
                $negotiation = MarketerNegotiation::query()->findOrFail($this->editingId);
                if (! $negotiation->canMarketerEdit()) {
                    $this->lockError = 'پس از ارسال سفارش برای مدیر، امکان ویرایش این مذاکره وجود ندارد.';
                    $this->closeForm();

                    return;
                }
                $negotiations->update(
                    $negotiation,
                    auth()->user(),
                    $negotiationPayload,
                    $customerPayload,
                    $filledCompanies,
                    $this->selectedExistingCompanyIds,
                    replaceCompanies: true,
                );
                $this->notice = 'مذاکره با موفقیت به‌روزرسانی شد.';
                session()->flash('success', $this->notice);
            } else {
                $negotiations->create(
                    auth()->user(),
                    $customerPayload,
                    $negotiationPayload,
                    $filledCompanies,
                    $this->selectedExistingCompanyIds,
                );
                Cache::put('marketer-nego-idem:'.$fingerprint, 1, 15);
                $this->notice = 'مذاکره جدید ثبت شد.';
                session()->flash('success', $this->notice);
            }

            $this->closeForm();
            $this->dispatch('pg:eventRefresh-marketer-negotiations-table');
        } catch (ValidationException $e) {
            if ($e->errors()['negotiation'] ?? null) {
                $this->lockError = collect($e->errors()['negotiation'])->first();
                $this->closeForm();

                return;
            }
            throw $e;
        } catch (Throwable $e) {
            Log::error('marketer.negotiation_save_failed', [
                'marketer_user_id' => auth()->id(),
                'editing_id' => $this->editingId,
                'message' => $e->getMessage(),
                'exception' => $e::class,
            ]);
            $this->addError('form', 'ذخیره مذاکره با خطا مواجه شد. لطفاً دوباره تلاش کنید.');
        } finally {
            optional($lock)->release();
            $this->saving = false;
        }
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
        $this->purchase_probability = null;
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

    private function normalizeFormValues(): void
    {
        if ($this->purchase_probability === '' || $this->purchase_probability === null) {
            $this->purchase_probability = null;
        } else {
            $this->purchase_probability = $this->latinDigits((string) $this->purchase_probability);
        }

        $rawAmount = trim((string) $this->estimated_amount);
        if ($rawAmount === '') {
            $this->estimated_amount = '';

            return;
        }

        $normalized = $this->latinDigits($rawAmount);
        $normalized = str_replace([',', '٬', ' ', '،'], '', $normalized);

        if ($normalized === '' || ! is_numeric($normalized)) {
            throw ValidationException::withMessages([
                'estimated_amount' => 'مبلغ احتمالی باید یک عدد معتبر باشد.',
            ]);
        }

        $this->estimated_amount = $normalized;
    }

    private function displayAmount(mixed $amount): string
    {
        if ($amount === null || $amount === '') {
            return '';
        }

        $normalized = rtrim(rtrim(number_format((float) $amount, 2, '.', ''), '0'), '.');

        return $normalized;
    }

    private function submissionFingerprint(): string
    {
        return sha1(json_encode([
            auth()->id(),
            $this->first_name,
            $this->last_name,
            $this->mobile,
            $this->national_id,
            $this->address,
            $this->purchase_probability,
            $this->estimated_amount,
            $this->notes,
            $this->negotiation_date,
            $this->status,
            $this->companies,
            $this->selectedExistingCompanyIds,
        ], JSON_UNESCAPED_UNICODE));
    }

    private function latinDigits(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }
}
