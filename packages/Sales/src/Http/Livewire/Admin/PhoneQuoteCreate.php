<?php

namespace Packages\Sales\Http\Livewire\Admin;

use Packages\Pricing\Models\PricingPlan;
use Packages\Sales\Models\Quote;
use Packages\Sales\Services\PhoneQuotes\PhoneQuoteAccessService;
use Packages\Sales\Services\PhoneQuotes\PhoneQuoteService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('admin.layouts.master')]
class PhoneQuoteCreate extends Component
{
    public int $step = 1;

    public string $softwareFamily = '';

    public string $planSlug = '';

    /** @var array<int, int> */
    public array $moduleIds = [];

    /** @var array<int, int> */
    public array $optionQuantities = [];

    public ?int $periodMonths = null;

    public bool $applyConcurrent = false;

    public array $calculation = [];

    public string $customerName = '';

    public string $customerPhone = '';

    public string $customerCompany = '';

    public string $customerNationalId = '';

    public string $customerNotes = '';

    public string $internalNotes = '';

    public string $manualDiscountAmount = '0';

    public int $validDays = 7;

    public bool $sendSmsAfterIssue = true;

    public ?string $formError = null;

    public bool $selectionReady = false;

    public function mount(): void
    {
        abort_unless(PhoneQuoteAccessService::canCreate(Auth::user()), 403);
    }

    public function selectFamily(string $family): void
    {
        if (! isset(Quote::SOFTWARE_FAMILIES[$family])) {
            return;
        }

        $this->softwareFamily = $family;
        $this->resetSelection();
        $this->formError = null;
        $this->step = 2;
    }

    #[On('phone-quote-selection-updated')]
    public function onPhoneQuoteSelectionUpdated(array $payload): void
    {
        $family = (string) ($payload['family'] ?? '');
        if ($this->softwareFamily !== '' && $family !== '' && $family !== $this->softwareFamily) {
            return;
        }

        if ($family !== '' && isset(Quote::SOFTWARE_FAMILIES[$family])) {
            $this->softwareFamily = $family;
        }

        $this->planSlug = (string) ($payload['plan_slug'] ?? '');
        $this->moduleIds = array_values(array_map('intval', $payload['module_ids'] ?? []));
        $this->optionQuantities = collect($payload['option_quantities'] ?? [])
            ->mapWithKeys(fn ($qty, $id) => [(int) $id => (int) $qty])
            ->all();
        $this->periodMonths = isset($payload['period_months']) && $payload['period_months'] !== null
            ? (int) $payload['period_months']
            : null;
        $this->applyConcurrent = (bool) ($payload['apply_concurrent'] ?? false);
        $this->calculation = is_array($payload['calculation'] ?? null) ? $payload['calculation'] : [];
        $this->selectionReady = $this->planSlug !== '' && ! empty($this->calculation['items']);
        $this->formError = null;
    }

    public function goToStep(int $step): void
    {
        if ($step < 1 || $step > 4) {
            return;
        }

        if ($step >= 2 && $this->softwareFamily === '') {
            $this->formError = 'ابتدا نرم‌افزار را انتخاب کنید.';

            return;
        }

        if ($step >= 3 && ! $this->selectionReady) {
            $this->formError = $this->softwareFamily === Quote::FAMILY_CLOUD
                ? 'از ماشین‌حساب ابری یک طرح آماده یا بسته اختصاصی را برای پیش‌فاکتور تأیید کنید.'
                : 'انتخاب‌های ماشین‌حساب را کامل کنید تا قیمت محاسبه شود.';

            return;
        }

        if ($step >= 4) {
            $this->validateCustomer();
        }

        $this->formError = null;
        $this->step = $step;
    }

    public function issue(PhoneQuoteService $service): void
    {
        $this->validateCustomer();
        $this->validate([
            'planSlug' => 'required|string',
            'softwareFamily' => 'required|in:sepidar,dasht,cloud',
            'manualDiscountAmount' => 'nullable|numeric|min:0',
            'validDays' => 'integer|min:1|max:60',
        ]);

        if (! $this->selectionReady) {
            $this->formError = 'انتخاب ماشین‌حساب آماده نیست.';

            return;
        }

        try {
            $result = $service->issue([
                'software_family' => $this->softwareFamily,
                'plan_slug' => $this->planSlug,
                'module_ids' => $this->moduleIds,
                'option_quantities' => $this->optionQuantities,
                'period_months' => $this->periodMonths,
                'apply_concurrent' => $this->applyConcurrent,
                'customer_name' => $this->customerName,
                'customer_phone' => $this->customerPhone,
                'customer_company' => $this->customerCompany,
                'customer_national_id' => $this->customerNationalId,
                'customer_notes' => $this->customerNotes,
                'internal_notes' => $this->internalNotes,
                'manual_discount_amount' => $this->manualDiscountAmount,
                'valid_days' => $this->validDays,
            ], Auth::user(), PhoneQuoteAccessService::canApplyDiscount(Auth::user()));

            $quote = $result['quote'];
            $plainToken = $result['plain_token'];
            $url = $service->publicUrl($plainToken);

            if ($this->sendSmsAfterIssue) {
                $sms = $service->queueSms($quote, Auth::user());
                $url = $sms['url'];
                $plainToken = $sms['plain_token'];
            }

            session()->flash('phone_quote_url', $url);
            session()->flash('phone_quote_token', $plainToken);
            session()->flash('success', 'پیش‌فاکتور '.$quote->quote_number.' صادر شد.');

            $this->redirect(route('admin.phone-quotes.show', $quote), navigate: true);
        } catch (ValidationException $e) {
            $this->formError = collect($e->errors())->flatten()->first();
            throw $e;
        } catch (\Throwable $e) {
            $this->formError = 'صدور پیش‌فاکتور ناموفق بود.';
            report($e);
        }
    }

    private function resetSelection(): void
    {
        $this->planSlug = '';
        $this->moduleIds = [];
        $this->optionQuantities = [];
        $this->periodMonths = null;
        $this->applyConcurrent = false;
        $this->calculation = [];
        $this->selectionReady = false;
    }

    private function validateCustomer(): void
    {
        $this->validate([
            'customerName' => 'required|string|min:3|max:120',
            'customerPhone' => 'required|string|max:20',
            'customerCompany' => 'nullable|string|max:150',
            'customerNationalId' => 'nullable|string|max:20',
            'customerNotes' => 'nullable|string|max:2000',
            'internalNotes' => 'nullable|string|max:2000',
        ], [
            'customerName.required' => 'نام مشتری الزامی است.',
            'customerPhone.required' => 'شماره موبایل الزامی است.',
        ]);
    }

    public function render()
    {
        $plan = $this->planSlug !== ''
            ? PricingPlan::query()->where('slug', $this->planSlug)->with(['product'])->first()
            : null;

        $canDiscount = PhoneQuoteAccessService::canApplyDiscount(Auth::user());
        $finalPreview = '0';
        if (! empty($this->calculation['total'])) {
            $finalPreview = bcsub((string) $this->calculation['total'], bcadd((string) $this->manualDiscountAmount, '0', 2), 2);
            if (bccomp($finalPreview, '0', 2) === -1) {
                $finalPreview = '0.00';
            }
        }

        return view('livewire.admin.phone-quotes.phone-quote-create', [
            'plan' => $plan,
            'canDiscount' => $canDiscount,
            'finalPreview' => $finalPreview,
            'families' => Quote::SOFTWARE_FAMILIES,
        ]);
    }
}
