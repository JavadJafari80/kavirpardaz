<?php

namespace App\Livewire\Admin\Settings;

use App\Services\SoftwareDocuments\SoftwareDocumentRenderer;
use App\Services\SoftwareDocuments\SoftwareDocumentTemplateService;
use App\Support\SoftwareDocuments\SoftwareDocumentType;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class SoftwareDocumentSettings extends Component
{
    use WithFileUploads;

    public string $activeType = SoftwareDocumentType::PROFORMA;

    public string $activeTab = 'branding';

    public int $version = 1;

    public bool $isPublished = false;

    /** @var array<string, mixed> */
    public array $settings = [];

    public $logoUpload;

    public $stampUpload;

    public $signatureUpload;

    public string $previewHtml = '';

    public string $statusMessage = '';

    protected SoftwareDocumentTemplateService $templates;

    protected SoftwareDocumentRenderer $renderer;

    public function boot(SoftwareDocumentTemplateService $templates, SoftwareDocumentRenderer $renderer): void
    {
        $this->templates = $templates;
        $this->renderer = $renderer;
    }

    public function mount(): void
    {
        $requested = request()->query('type');
        if (SoftwareDocumentType::isValid((string) $requested)) {
            $this->activeType = (string) $requested;
        }

        $this->loadType($this->activeType);
    }

    public function switchType(string $type): void
    {
        if (! SoftwareDocumentType::isValid($type)) {
            return;
        }

        $this->activeType = $type;
        $this->loadType($type);
        $this->statusMessage = '';
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function loadType(string $type): void
    {
        $template = $this->templates->getOrCreate($type);
        $this->version = (int) $template->version;
        $this->isPublished = (bool) $template->is_published;
        $this->settings = $template->settingsMerged();
        $this->refreshPreview();
    }

    public function updated($name): void
    {
        if (in_array((string) $name, ['logoUpload', 'stampUpload', 'signatureUpload'], true)) {
            $this->persistUploads();
            $this->refreshPreview();

            return;
        }

        if (str_starts_with((string) $name, 'settings.sections')) {
            foreach ($this->settings['sections'] ?? [] as $i => $section) {
                if (($section['key'] ?? null) === 'items') {
                    $this->settings['sections'][$i]['visible'] = true;
                }
            }
        }

        if (str_starts_with((string) $name, 'settings.')) {
            $this->refreshPreview();
        }
    }

    public function refreshPreview(): void
    {
        $this->previewHtml = $this->renderer->previewHtml($this->activeType, $this->settings);
    }

    public function moveSection(int $index, string $direction): void
    {
        $sections = $this->settings['sections'] ?? [];
        $target = $direction === 'up' ? $index - 1 : $index + 1;
        if (! isset($sections[$index], $sections[$target])) {
            return;
        }

        $tmp = $sections[$index];
        $sections[$index] = $sections[$target];
        $sections[$target] = $tmp;
        $this->settings['sections'] = array_values($sections);
        $this->refreshPreview();
    }

    public function saveDraft(): void
    {
        $this->persistUploads();
        $template = $this->templates->saveDraft($this->activeType, $this->settings);
        $this->version = (int) $template->version;
        $this->isPublished = (bool) $template->is_published;
        $this->settings = $template->settingsMerged();
        $this->statusMessage = 'پیش‌نویس ذخیره شد.';
        $this->refreshPreview();
    }

    public function publish(): void
    {
        $this->persistUploads();
        $this->templates->saveDraft($this->activeType, $this->settings);
        $template = $this->templates->publish($this->activeType, auth()->id());
        $this->version = (int) $template->version;
        $this->isPublished = true;
        $this->settings = $template->settingsMerged();
        $this->statusMessage = 'قالب نسخه '.$this->version.' منتشر شد. اسناد جدید از این نسخه استفاده می‌کنند.';
        $this->refreshPreview();
    }

    protected function persistUploads(): void
    {
        foreach ([
            'logoUpload' => 'logo_path',
            'stampUpload' => 'stamp_path',
            'signatureUpload' => 'signature_path',
        ] as $prop => $key) {
            if ($this->{$prop}) {
                $path = $this->{$prop}->store('software-docs/'.$this->activeType, 'public');
                $this->settings['branding'][$key] = $path;
                $this->{$prop} = null;
            }
        }
    }

    public function removeAsset(string $key): void
    {
        $path = $this->settings['branding'][$key] ?? null;
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
        $this->settings['branding'][$key] = null;
        $this->refreshPreview();
    }

    public function render()
    {
        return view('livewire.admin.settings.software-document-settings', [
            'typeLabels' => SoftwareDocumentType::labels(),
            'tabs' => [
                'branding' => 'برندینگ',
                'seller' => 'فروشنده',
                'buyer' => 'خریدار',
                'columns' => 'جدول اقلام',
                'bank' => 'بانک و پرداخت',
                'terms' => 'سربرگ و شرایط',
                'sections' => 'بخش‌ها',
                'advanced' => 'پیشرفته',
                'preview' => 'پیش‌نمایش',
            ],
            'columnLabels' => [
                'row' => 'ردیف',
                'description' => 'شرح',
                'qty' => 'تعداد',
                'unit_price' => 'مبلغ واحد',
                'line_gross' => 'مبلغ کل',
                'discount_percent' => 'درصد تخفیف',
                'discount_amount' => 'مبلغ تخفیف',
                'line_net' => 'پس از تخفیف',
                'tax' => 'مالیات',
                'line_payable' => 'جمع با مالیات',
            ],
            'buyerFieldLabels' => [
                'name' => 'نام',
                'mobile' => 'موبایل',
                'email' => 'ایمیل',
                'company' => 'سازمان/برند',
                'national_id' => 'شناسه/کد ملی',
                'address' => 'آدرس',
                'city' => 'شهر',
            ],
            'sectionLabels' => [
                'header' => 'سربرگ',
                'seller' => 'فروشنده',
                'buyer' => 'خریدار',
                'items' => 'اقلام',
                'bank' => 'بانک',
                'stamp' => 'مهر و امضا',
                'terms' => 'شرایط',
                'footer' => 'پابرگ',
            ],
        ])->layout('admin.layouts.master');
    }
}
