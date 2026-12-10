<?php

namespace Packages\Sales\Http\Livewire\Public;

use Packages\Customers\Models\Customer;
use Packages\Sales\Services\CheckoutService;
use Packages\Sales\Support\CheckoutBuyerValidator;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The single checkout form shared by all calculators. The URL carries the
 * customer's selections only; every amount is recalculated on the server from
 * the general pricing engine before the order is written.
 */
class CheckoutForm extends Component
{
    public string $plan = '';

    /** @var array<int, int> */
    public array $modules = [];

    /** @var array<int|string, int> */
    public array $options = [];

    public ?int $period = null;

    public string $step = 'identity';

    public string $buyerName = '';

    public string $buyerMobile = '';

    public string $customerType = CheckoutBuyerValidator::TYPE_INDIVIDUAL;

    public string $buyerNationalId = '';

    public string $buyerCompany = '';

    public string $buyerCompanyNationalId = '';

    public string $buyerAddress = '';

    public string $buyerPostalCode = '';

    public ?array $context = null;

    public ?string $contextError = null;

    public function mount(CheckoutService $checkout): void
    {
        $query = request()->query();

        $this->plan = (string) ($query['plan'] ?? '');

        $this->modules = array_values(array_filter(
            array_map('intval', (array) ($query['modules'] ?? [])),
            fn ($id) => $id > 0
        ));

        $this->options = collect((array) ($query['options'] ?? []))
            ->mapWithKeys(fn ($qty, $key) => [(int) $key => max(0, (int) $qty)])
            ->filter(fn ($qty) => $qty > 0)
            ->all();

        $this->period = isset($query['period']) ? (int) $query['period'] : null;

        $this->resolveContext($checkout);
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

    public function resolveContext(CheckoutService $checkout): void
    {
        $this->contextError = null;

        if ($this->plan === '') {
            $this->contextError = 'اطلاعات انتخاب محصولات ناقص است. لطفاً از ماشین‌حساب همان محصول استفاده کنید.';

            return;
        }

        try {
            $this->context = $checkout->buildContext($this->plan, $this->modules, $this->options, $this->period);
        } catch (ValidationException $e) {
            $this->context = null;
            $this->contextError = collect($e->errors())->flatten()->first() ?? 'انتخاب‌های ارسالی معتبر نیستند.';
        }
    }

    public function goToReview(): void
    {
        if ($this->context === null) {
            $this->contextError = $this->contextError ?: 'انتخاب‌های ارسالی معتبر نیستند.';

            return;
        }

        $this->validate(
            CheckoutBuyerValidator::livewireRules($this->customerType),
            CheckoutBuyerValidator::livewireMessages()
        );

        $this->step = 'review';
    }

    public function backToIdentity(): void
    {
        $this->step = 'identity';
    }

    public function confirmOrder(CheckoutService $checkout)
    {
        if ($this->context === null) {
            $this->contextError = $this->contextError ?: 'انتخاب‌های ارسالی معتبر نیستند.';

            return;
        }

        $this->validate(
            CheckoutBuyerValidator::livewireRules($this->customerType),
            CheckoutBuyerValidator::livewireMessages()
        );

        try {
            $order = $checkout->createOrder(
                $this->plan,
                $this->modules,
                $this->options,
                $this->period,
                [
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
                ],
                auth()->user()
            );
        } catch (ValidationException $e) {
            $this->step = 'identity';
            throw $e;
        }

        return $this->redirect(route('checkout.payment', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));
    }

    public function render()
    {
        return view('livewire.public.checkout-form', [
            'context' => $this->context,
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
        $this->buyerName = $this->buyerName !== '' ? $this->buyerName : trim((string) ($user->name.' '.($user->last_name ?? '')));
        $this->buyerMobile = $this->buyerMobile !== '' ? $this->buyerMobile : (string) ($user->phone ?? '');

        if (! filled($user->phone)) {
            return;
        }

        $customer = Customer::query()->where('mobile', $user->phone)->first();
        if (! $customer) {
            return;
        }

        if ($this->buyerName === '' && filled($customer->full_name)) {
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
        } elseif (filled($customer->company_postal_code)) {
            $this->buyerPostalCode = (string) $customer->company_postal_code;
        }
    }
}
