<?php

namespace Packages\Pricing\Http\Livewire\Concerns;

use Packages\Pricing\Models\PricingPlan;
use App\Services\SoftwareDocuments\InstantProformaService;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait DownloadsInstantProforma
{
    public string $proformaName = '';

    public string $proformaMobile = '';

    public string $proformaEmail = '';

    public string $proformaCompany = '';

    public bool $showProformaForm = false;

    public ?string $proformaError = null;

    public ?string $proformaSuccess = null;

    protected function bootProformaDefaults(): void
    {
        $user = auth()->user();
        if ($user) {
            $this->proformaName = $this->proformaName !== '' ? $this->proformaName : (string) ($user->name ?? '');
            $this->proformaEmail = $this->proformaEmail !== '' ? $this->proformaEmail : (string) ($user->email ?? '');
            $this->proformaMobile = $this->proformaMobile !== '' ? $this->proformaMobile : (string) ($user->phone ?? '');
        }
    }

    public function toggleProformaForm(): void
    {
        $this->showProformaForm = ! $this->showProformaForm;
        $this->proformaError = null;
        $this->proformaSuccess = null;
    }

    public function downloadInstantProforma(InstantProformaService $service): ?StreamedResponse
    {
        $this->proformaError = null;
        $this->proformaSuccess = null;

        $this->validate([
            'proformaName' => 'required|string|min:3|max:120',
            'proformaMobile' => 'required|string|max:20',
            'proformaEmail' => 'nullable|email|max:255',
            'proformaCompany' => 'nullable|string|max:150',
        ], [
            'proformaName.required' => 'نام و نام خانوادگی الزامی است.',
            'proformaName.min' => 'نام را کامل وارد کنید.',
            'proformaMobile.required' => 'شماره موبایل الزامی است.',
            'proformaEmail.email' => 'ایمیل معتبر نیست.',
        ]);

        $plan = $this->resolveProformaPlan();
        if (! $plan) {
            $this->proformaError = 'طرح قیمت‌گذاری مشخص نیست.';

            return null;
        }

        if (empty($this->calculation) || empty($this->calculation['items'])) {
            $this->proformaError = 'ابتدا پیکربندی را کامل کنید تا قیمت محاسبه شود.';

            return null;
        }

        try {
            $quote = $service->createQuoteFromCalculation(
                $plan,
                $this->calculation,
                [
                    'name' => $this->proformaName,
                    'mobile' => $this->proformaMobile,
                    'email' => $this->proformaEmail,
                    'company' => $this->proformaCompany,
                ],
                auth()->user()
            );

            $this->proformaSuccess = 'پیش‌فاکتور '.$quote->quote_number.' آماده شد.';

            return $service->downloadPdf($quote);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }
            $this->proformaError = collect($e->errors())->flatten()->first() ?: 'اطلاعات واردشده معتبر نیست.';

            return null;
        } catch (\Throwable $e) {
            report($e);
            $this->proformaError = 'خطا در صدور پیش‌فاکتور. لطفاً دوباره تلاش کنید.';

            return null;
        }
    }

    abstract protected function resolveProformaPlan(): ?PricingPlan;
}
