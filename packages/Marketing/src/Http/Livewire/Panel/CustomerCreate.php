<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use Packages\Customers\Models\Customer;
use Packages\Catalog\Models\Product;
use Packages\Marketing\Services\MarketerCustomerService;
use Livewire\Attributes\Title;

#[Title('ثبت مشتری | پنل بازاریاب')]
class CustomerCreate extends MarketerPage
{
    public string $first_name = '';

    public string $last_name = '';

    public string $company_name = '';

    public string $mobile = '';

    public string $national_id = '';

    public string $company_national_id = '';

    public string $registration_code = '';

    public string $economic_code = '';

    public string $address = '';

    public string $company_address = '';

    public string $company_postal_code = '';

    public ?int $purchase_probability = null;

    public string $estimated_amount = '';

    public string $negotiation_notes = '';

    public string $negotiation_date = '';

    public string $negotiation_status = Customer::NEGOTIATION_NEW;

    public ?int $interested_product_id = null;

    public function mount(): void
    {
        $this->negotiation_date = now()->toDateString();
    }

    public function save(MarketerCustomerService $customers)
    {
        $this->validate([
            'first_name' => 'required_without:company_name|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'company_name' => 'nullable|string|max:200',
            'mobile' => 'nullable|string|max:15',
            'national_id' => 'nullable|string|max:20',
            'purchase_probability' => 'nullable|integer|min:0|max:100',
            'estimated_amount' => 'nullable|numeric|min:0',
            'negotiation_status' => 'required|in:'.implode(',', array_keys(Customer::NEGOTIATION_STATUSES)),
            'interested_product_id' => 'nullable|exists:products,id',
        ], [
            'first_name.required_without' => 'نام یا نام شرکت الزامی است.',
        ]);

        $customer = $customers->createForMarketer(auth()->user(), [
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'company_name' => $this->company_name ?: null,
            'mobile' => $this->mobile,
            'national_id' => $this->national_id ?: null,
            'company_national_id' => $this->company_national_id ?: null,
            'registration_code' => $this->registration_code ?: null,
            'economic_code' => $this->economic_code ?: null,
            'address' => $this->address ?: null,
            'company_address' => $this->company_address ?: null,
            'company_postal_code' => $this->company_postal_code ?: null,
            'purchase_probability' => $this->purchase_probability,
            'estimated_amount' => $this->estimated_amount !== '' ? $this->estimated_amount : null,
            'negotiation_notes' => $this->negotiation_notes ?: null,
            'negotiation_date' => $this->negotiation_date ?: null,
            'negotiation_status' => $this->negotiation_status,
            'interested_product_id' => $this->interested_product_id,
        ]);

        session()->flash('success', 'مشتری با موفقیت ثبت شد.');

        return redirect()->route('marketer.customers.show', $customer);
    }

    public function render()
    {
        $products = Product::query()
            ->where('is_active', true)
            ->where('publish_status', Product::PUBLISH_PUBLISHED)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('livewire.marketer.customer-create', [
            'products' => $products,
            'negotiationStatuses' => Customer::NEGOTIATION_STATUSES,
        ]);
    }
}