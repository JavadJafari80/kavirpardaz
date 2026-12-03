<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Marketing\Models\MarketerContractTemplate;
use Packages\Marketing\Services\MarketerContractSettingsService;
use Packages\Marketing\Services\MarketerContractService;
use Packages\Marketing\Services\MarketerContractTemplateService;
use Livewire\Component;

class ContractSettings extends Component
{
    public string $activeTab = 'company';

    public string $company_name = '';

    public string $registration_number = '';

    public string $national_id = '';

    public string $representative_name = '';

    public string $representative_title = '';

    public string $address = '';

    public string $phone = '';

    public string $settlement_terms = '';

    public string $template_title = '';

    public string $template_body = '';

    public string $previewHtml = '';

    public function mount(MarketerContractSettingsService $settings, MarketerContractTemplateService $templates): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $company = $settings->company();
        foreach ($company as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = (string) $value;
            }
        }

        $template = $templates->ensureDefaultGeneral(auth()->user());
        $this->template_title = $template->title;
        $this->template_body = $template->body_html;
        $this->refreshPreview($settings, $templates, app(MarketerContractService::class));
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function saveCompany(MarketerContractSettingsService $settings): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $settings->saveCompany([
            'company_name' => $this->company_name,
            'registration_number' => $this->registration_number,
            'national_id' => $this->national_id,
            'representative_name' => $this->representative_name,
            'representative_title' => $this->representative_title,
            'address' => $this->address,
            'phone' => $this->phone,
            'settlement_terms' => $this->settlement_terms,
        ], auth()->user());

        session()->flash('success', 'مشخصات شرکت ذخیره شد.');
        $this->refreshPreview($settings, app(MarketerContractTemplateService::class), app(MarketerContractService::class));
    }

    public function publishTemplate(MarketerContractTemplateService $templates, MarketerContractSettingsService $settings, MarketerContractService $contracts): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $templates->publishGeneral($this->template_title, $this->template_body, auth()->user());
        session()->flash('success', 'نسخه جدید قرارداد عمومی منتشر شد.');
        $this->refreshPreview($settings, $templates, $contracts);
    }

    public function refreshPreview(
        MarketerContractSettingsService $settings,
        MarketerContractTemplateService $templates,
        MarketerContractService $contracts
    ): void {
        $template = new MarketerContractTemplate([
            'version' => $templates->activeGeneral()?->version ?? 1,
            'body_html' => $this->template_body !== '' ? $this->template_body : $templates->defaultGeneralBody(),
        ]);

        $sampleMarketer = [
            'full_name' => 'نمونه بازاریاب',
            'father_name' => '—',
            'national_id' => '**********',
            'mobile' => '09*********',
            'address' => '—',
            'iban' => 'IR************************',
        ];

        $this->previewHtml = $contracts->previewHtml($settings->company(), $sampleMarketer, null, $template);
    }

    public function render(MarketerContractSettingsService $settings, MarketerContractTemplateService $templates)
    {
        $completeness = $settings->completeness();
        $active = $templates->activeGeneral();

        return view('livewire.admin.marketer.contract-settings', [
            'completeness' => $completeness,
            'activeTemplate' => $active,
        ])->layout('admin.layouts.master');
    }
}
