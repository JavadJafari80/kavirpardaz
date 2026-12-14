<?php

namespace Packages\Sales\Http\Livewire\Public;

use Packages\Customers\Models\Customer;
use Packages\Sales\Services\CheckoutService;
use Packages\Sales\Support\CheckoutBuyerValidator;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Direct purchase for a fixed-price product. The payable total is quoted
 * again on the server when the order is created.
 */
class FixedProductPurchase extends Component
{
    public string $slug = '';

    public string $buyerName = '';

    public string $buyerMobile = '';

    public string $customerType = CheckoutBuyerValidator::TYPE_INDIVIDUAL;

    public string $buyerNationalId = '';

    public string $buyerCompany = '';

    public string $buyerCompanyNationalId = '';

    public string $buyerAddress = '';

    public string $buyerPostalCode = '';

    public bool $showBuyer = false;

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        $this->prefillBuyer();
    }

    public function updatedCustomerType(string $value): void
    {
        if ($value === CheckoutBuyerValidator::TYPE_INDIVIDUAL) {
            $this->buyerCompany = '';
            $this->buyerCompanyNationalId = '';
            $this->resetValidation(['buyerCompany', 'buyerCompanyNationalId']);
        }

        if ($value === CheckoutBuyerValidator::TYPE_COMPANY) {
            $this->buyerNationalId = '';
            $this->resetValidation(['buyerNationalId']);
        }
    }

    public function openBuyer(): void
    {
        $this->showBuyer = true;
    }

    public function buy(CheckoutService $checkout)
    {
        $this->showBuyer = true;

        $this->validate(
            CheckoutBuyerValidator::livewireRules($this->customerType),
            CheckoutBuyerValidator::livewireMessages()
        );

        try {
            $order = $checkout->createFixedOrder($this->slug, [
                'name' => $this->buyerName,
                'mobile' => $this->buyerMobile,
                'type' => $this->customerType,
                'national_id' => $this->customerType === CheckoutBuyerValidator::TYPE_INDIVIDUAL
                    ? $this->buyerNationalId
                    : null,
                'company' => $this->customerType === CheckoutBuyerValidator::TYPE_COMPANY
                    ? $this->buyerCompany
                    : null,
                'company_national_id' => $this->customerType === CheckoutBuyerValidator::TYPE_COMPANY
                    ? $this->buyerCompanyNationalId
                    : null,
                'address' => $this->buyerAddress,
                'postal_code' => $this->buyerPostalCode,
            ], auth()->user());
        } catch (ValidationException $e) {
            $this->addError('buyerName', collect($e->errors())->flatten()->first() ?? 'ثبت سفارش ممکن نیست.');

            return;
        }

        return $this->redirect(route('checkout.payment', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));
    }

    public function render(CheckoutService $checkout)
    {
        return view('livewire.public.fixed-product-purchase', [
            'quote' => $checkout->quoteFixed($this->slug),
            'typeLabels' => [
                CheckoutBuyerValidator::TYPE_INDIVIDUAL => 'شخص حقیقی',
                CheckoutBuyerValidator::TYPE_COMPANY => 'شخص حقوقی',
            ],
        ]);
    }

    private function prefillBuyer(): void
    {
        if (! auth()->check()) {
            return;
        }

        $user = auth()->user();
        $this->buyerName = trim((string) ($user->name.' '.($user->last_name ?? '')));
        $this->buyerMobile = (string) ($user->phone ?? '');

        if (! filled($user->phone)) {
            return;
        }

        $customer = Customer::query()->where('mobile', $user->phone)->first();
        if (! $customer) {
            return;
        }

        if (filled($customer->full_name)) {
            $this->buyerName = (string) $customer->full_name;
        }

        if (in_array($customer->type, [Customer::TYPE_INDIVIDUAL, Customer::TYPE_COMPANY], true)) {
            $this->customerType = $customer->type;
        }

        if ($customer->type === Customer::TYPE_INDIVIDUAL && filled($customer->national_id)) {
            $this->buyerNationalId = (string) $customer->national_id;
        }

        if ($customer->type === Customer::TYPE_COMPANY) {
            $this->buyerCompany = (string) ($customer->company_name ?? '');
            $this->buyerCompanyNationalId = (string) ($customer->company_national_id ?? '');
        }

        if (filled($customer->address)) {
            $this->buyerAddress = (string) $customer->address;
        }

        if (filled($customer->postal_code)) {
            $this->buyerPostalCode = (string) $customer->postal_code;
        }
    }
}
