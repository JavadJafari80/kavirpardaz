<?php

namespace Packages\Marketing\Http\Livewire\Public;

use App\Livewire\Concerns\WithProvinceCitySelect;
use Packages\Marketing\Models\MarketerContract;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Marketing\Services\MarketerContractService;
use Packages\Marketing\Services\MarketerContractSettingsService;
use Packages\Marketing\Services\MarketerContractTemplateService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('وضعیت درخواست همکاری | کویر پرداز ارگ')]
class Pending extends Component
{
    use WithProvinceCitySelect;

    public string $name = '';

    public string $last_name = '';

    public string $father_name = '';

    public string $national_id = '';

    public string $address = '';

    public string $city = '';

    public string $iban = '';

    public string $bank_account_holder = '';

    public bool $iban_ownership_confirmed = false;

    public string $reviewReason = '';

    public string $contractHtml = '';

    public ?int $activeContractId = null;

    public function mount(
        MarketerContractService $contracts,
        MarketerContractSettingsService $settings,
        MarketerContractTemplateService $templates
    ): void {
        $user = auth()->user();
        if (! $user) {
            $this->redirect(route('login'), navigate: false);

            return;
        }

        $profile = $user->marketerProfile;
        if (! $profile) {
            $this->redirect(route('affiliate', ['apply' => 1]), navigate: false);

            return;
        }

        if ($profile->isApproved()) {
            $this->redirect(route('marketer.dashboard'), navigate: false);

            return;
        }

        $this->fillFromProfile($profile);
        $this->prepareContractView($profile, $contracts, $settings, $templates);
    }

    public function saveProfile(MarketerContractService $contracts): void
    {
        $this->validate(
            $this->provinceCityValidationRules(),
            $this->provinceCityValidationMessages()
        );
        $this->syncProvinceCityNames();

        $profile = $this->requireProfile();
        $contracts->updateContractProfile($profile, [
            'name' => $this->name,
            'last_name' => $this->last_name,
            'father_name' => $this->father_name,
            'national_id' => $this->national_id,
            'address' => $this->address,
            'city' => $this->city,
            'iban' => $this->iban,
            'bank_account_holder' => $this->bank_account_holder,
            'iban_ownership_confirmed' => $this->iban_ownership_confirmed,
            'actor' => auth()->user(),
        ]);

        session()->flash('success', 'اطلاعات قرارداد ذخیره شد.');
        $this->fillFromProfile($profile->fresh(['user']));
        $this->prepareContractView(
            $profile->fresh(['user']),
            app(MarketerContractService::class),
            app(MarketerContractSettingsService::class),
            app(MarketerContractTemplateService::class)
        );
    }

    public function acceptGeneral(MarketerContractService $contracts): void
    {
        $profile = $this->requireProfile()->load('user');
        if (! $profile->isContractProfileComplete()) {
            $this->addError('profile', 'ابتدا اطلاعات ضروری قرارداد را تکمیل کنید.');

            return;
        }

        $contract = $contracts->latestContract($profile, MarketerContract::TYPE_GENERAL)
            ?? $contracts->issueGeneralContract($profile, $profile->user);

        $contracts->acceptGeneralContract(
            $profile,
            $contract,
            request()->ip(),
            (string) request()->userAgent()
        );

        session()->flash('success', 'قرارداد عمومی پذیرفته شد. کارشناسان شرکت به‌زودی تماس می‌گیرند.');
        $this->redirect(route('affiliate.pending'), navigate: false);
    }

    public function acceptFinal(MarketerContractService $contracts): void
    {
        $profile = $this->requireProfile();
        $contract = $contracts->latestContract($profile, MarketerContract::TYPE_FINAL);
        if (! $contract) {
            $this->addError('contract', 'قرارداد نهایی هنوز صادر نشده است.');

            return;
        }

        $contracts->acceptFinalContract(
            $profile,
            $contract,
            request()->ip(),
            (string) request()->userAgent()
        );

        session()->flash('success', 'قرارداد نهایی پذیرفته شد و برای تأیید مدیر ارسال گردید.');
        $this->redirect(route('affiliate.pending'), navigate: false);
    }

    public function requestReview(MarketerContractService $contracts): void
    {
        $this->validate(['reviewReason' => 'required|string|min:5|max:1000']);
        $profile = $this->requireProfile();
        $contract = $contracts->latestContract($profile, MarketerContract::TYPE_FINAL);
        if (! $contract) {
            $this->addError('contract', 'قرارداد نهایی یافت نشد.');

            return;
        }

        $contracts->requestFinalContractReview($profile, $contract, $this->reviewReason);
        $this->reviewReason = '';
        session()->flash('success', 'درخواست بررسی مجدد ثبت شد.');
        $this->redirect(route('affiliate.pending'), navigate: false);
    }

    public function render()
    {
        $profile = auth()->user()?->marketerProfile?->load('user');

        return view('livewire.public.affiliate.pending', array_merge([
            'profile' => $profile,
            'statuses' => MarketerProfile::STATUSES,
            'completeness' => $profile?->contractProfileCompleteness() ?? ['complete' => false, 'missing' => []],
        ], $this->provinceCitySelectData()));
    }

    private function requireProfile(): MarketerProfile
    {
        $profile = auth()->user()?->marketerProfile;
        abort_unless($profile, 403);

        return $profile;
    }

    private function fillFromProfile(MarketerProfile $profile): void
    {
        $user = $profile->user;
        $this->name = (string) ($user?->name ?? '');
        $this->last_name = (string) ($user?->last_name ?? '');
        $this->father_name = (string) ($profile->father_name ?? '');
        $this->national_id = (string) ($profile->national_id ?? '');
        $this->address = (string) ($profile->address ?? '');
        $this->city = (string) ($profile->city ?? '');
        $this->iban = (string) ($profile->iban ?? '');
        $this->bank_account_holder = (string) ($profile->bank_account_holder ?? '');
        $this->iban_ownership_confirmed = (bool) $profile->iban_ownership_confirmed;
        $this->hydrateProvinceCitySelect($this->city);
    }

    private function prepareContractView(
        MarketerProfile $profile,
        MarketerContractService $contracts,
        MarketerContractSettingsService $settings,
        MarketerContractTemplateService $templates
    ): void {
        $this->contractHtml = '';
        $this->activeContractId = null;

        if (in_array($profile->status, [
            MarketerProfile::STATUS_FINAL_CONTRACT_PENDING,
            MarketerProfile::STATUS_MANAGER_APPROVAL_PENDING,
            MarketerProfile::STATUS_APPROVED,
        ], true)) {
            $final = $contracts->latestContract($profile, MarketerContract::TYPE_FINAL);
            if ($final) {
                $this->contractHtml = $this->safeContractHtml($final->body_html);
                $this->activeContractId = $final->id;

                return;
            }
        }

        if (in_array($profile->status, [
            MarketerProfile::STATUS_GENERAL_CONTRACT_PENDING,
            MarketerProfile::STATUS_REGISTERED,
            MarketerProfile::STATUS_PENDING,
        ], true) || ! $profile->general_contract_accepted_at) {
            if ($profile->isContractProfileComplete() && $settings->isComplete()) {
                try {
                    $general = $contracts->latestContract($profile, MarketerContract::TYPE_GENERAL)
                        ?? $contracts->issueGeneralContract($profile, $profile->user);
                    $this->contractHtml = $this->safeContractHtml($general->body_html);
                    $this->activeContractId = $general->id;
                } catch (\Throwable) {
                    $template = $templates->ensureDefaultGeneral();
                    $this->contractHtml = $this->safeContractHtml($contracts->previewHtml(
                        $settings->company(),
                        $contracts->marketerSnapshot($profile),
                        null,
                        $template
                    ));
                }
            }
        }
    }

    private function safeContractHtml(?string $html): string
    {
        return app(\Packages\Articles\Services\HtmlSanitizer::class)->sanitize($html);
    }
}
