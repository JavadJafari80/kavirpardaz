<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use Packages\Marketing\Models\Company;
use Packages\Marketing\Models\MarketerCustomerActivity;
use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Services\MarketerActivityService;
use Packages\Marketing\Services\MarketerNegotiationService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;

#[Title('جزئیات مذاکره | پنل بازاریاب')]
class CustomerShow extends MarketerPage
{
    public MarketerNegotiation $negotiation;

    public string $activity_type = MarketerCustomerActivity::TYPE_PHONE;

    public string $activity_date = '';

    public string $activity_description = '';

    public bool $showCompanyForm = false;

    public string $company_name = '';

    public string $company_national_id = '';

    public string $registration_code = '';

    public string $economic_code = '';

    public string $company_address = '';

    public string $postal_code = '';

    public string $company_phone = '';

    public ?int $attachExistingCompanyId = null;

    public string $lockError = '';

    public function mount(MarketerNegotiation $negotiation, MarketerNegotiationService $negotiations): void
    {
        // Support legacy /customers/{customer} by resolving negotiation from customer id when bound wrongly.
        $negotiations->assertOwns($negotiation, auth()->user());
        $this->negotiation = $negotiation->load(['customer', 'companies', 'orders.product', 'activities']);
        $this->activity_date = now()->toDateString();
    }

    public function openCompanyForm(MarketerNegotiationService $negotiations): void
    {
        $negotiations->assertOwns($this->negotiation, auth()->user());
        try {
            $negotiations->assertEditable($this->negotiation);
        } catch (ValidationException $e) {
            $this->lockError = collect($e->errors())->flatten()->first() ?: 'پس از ارسال سفارش برای مدیر، امکان ویرایش این مذاکره وجود ندارد.';

            return;
        }

        $this->lockError = '';
        $this->showCompanyForm = true;
        $this->resetValidation();
    }

    public function closeCompanyForm(): void
    {
        $this->showCompanyForm = false;
        $this->reset([
            'company_name',
            'company_national_id',
            'registration_code',
            'economic_code',
            'company_address',
            'postal_code',
            'company_phone',
            'attachExistingCompanyId',
        ]);
    }

    public function saveCompany(MarketerNegotiationService $negotiations): void
    {
        try {
            $negotiations->assertEditable($this->negotiation);
        } catch (ValidationException $e) {
            $this->lockError = collect($e->errors())->flatten()->first() ?: 'پس از ارسال سفارش برای مدیر، امکان ویرایش این مذاکره وجود ندارد.';
            $this->closeCompanyForm();

            return;
        }

        if ($this->attachExistingCompanyId) {
            $negotiations->attachExistingCompany($this->negotiation, auth()->user(), (int) $this->attachExistingCompanyId);
        } else {
            $this->validate([
                'company_name' => 'required|string|max:200',
                'company_national_id' => 'nullable|string|max:20',
                'economic_code' => 'nullable|string|max:50',
            ]);

            $negotiations->attachCompany($this->negotiation, auth()->user(), [
                'name' => $this->company_name,
                'company_national_id' => $this->company_national_id,
                'registration_code' => $this->registration_code,
                'economic_code' => $this->economic_code,
                'address' => $this->company_address,
                'postal_code' => $this->postal_code,
                'phone' => $this->company_phone,
            ]);
        }

        $this->negotiation->load(['companies', 'orders.product', 'activities', 'customer']);
        $this->closeCompanyForm();
        session()->flash('success', 'شرکت به مذاکره اضافه شد.');
    }

    public function recordActivity(MarketerActivityService $activities): void
    {
        $this->validate([
            'activity_type' => 'required|in:'.implode(',', array_keys(MarketerCustomerActivity::TYPES)),
            'activity_date' => 'required|date',
            'activity_description' => 'required|string|min:3|max:2000',
        ]);

        $activities->record($this->negotiation->customer, auth()->user(), [
            'type' => $this->activity_type,
            'activity_date' => $this->activity_date,
            'description' => $this->activity_description,
            'negotiation_id' => $this->negotiation->id,
        ]);

        $this->activity_description = '';
        $this->negotiation->load('activities');
        session()->flash('success', 'فعالیت ثبت شد.');
    }

    public function render(MarketerNegotiationService $negotiations)
    {
        $orders = MarketerOrder::query()
            ->where('negotiation_id', $this->negotiation->id)
            ->where('marketer_user_id', auth()->id())
            ->with(['product', 'company'])
            ->orderByDesc('id')
            ->get();

        return view('livewire.marketer.customer-show', [
            'orders' => $orders,
            'activityTypes' => MarketerCustomerActivity::TYPES,
            'negotiationStatuses' => MarketerNegotiation::STATUSES,
            'reusableCompanies' => $negotiations->reusableCompaniesFor(auth()->user())
                ->reject(fn (Company $c) => $this->negotiation->companies->contains('id', $c->id)),
        ]);
    }
}
