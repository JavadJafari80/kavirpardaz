<?php

namespace Packages\Sales\Http\Livewire\Public;

use Packages\Sales\Services\CheckoutService;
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

    public string $buyerName = '';

    public string $buyerMobile = '';

    public string $buyerCompany = '';

    public string $buyerNationalId = '';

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

        if (auth()->check()) {
            $user = auth()->user();
            $this->buyerName = $this->buyerName !== '' ? $this->buyerName : (string) $user->name;
            $this->buyerMobile = $this->buyerMobile !== '' ? $this->buyerMobile : (string) ($user->phone ?? '');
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

    public function confirmOrder(CheckoutService $checkout)
    {
        if ($this->context === null) {
            $this->contextError = $this->contextError ?: 'انتخاب‌های ارسالی معتبر نیستند.';

            return;
        }

        $this->validate([
            'buyerName' => 'required|string|min:3|max:120',
            'buyerMobile' => 'required|string',
            'buyerCompany' => 'nullable|string|max:150',
            'buyerNationalId' => 'nullable|string|max:20',
        ], [
            'buyerName.required' => 'نام و نام خانوادگی را وارد کنید.',
            'buyerName.min' => 'نام و نام خانوادگی را کامل وارد کنید.',
            'buyerMobile.required' => 'شماره موبایل را وارد کنید.',
        ]);

        $order = $checkout->createOrder(
            $this->plan,
            $this->modules,
            $this->options,
            $this->period,
            [
                'name' => $this->buyerName,
                'mobile' => $this->buyerMobile,
                'company' => $this->buyerCompany ?: null,
                'national_id' => $this->buyerNationalId ?: null,
            ],
            auth()->user()
        );

        return $this->redirect(route('checkout.payment', [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ]));
    }

    public function render()
    {
        return view('livewire.public.checkout-form', [
            'context' => $this->context,
        ]);
    }
}
