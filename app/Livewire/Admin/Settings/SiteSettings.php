<?php

namespace App\Livewire\Admin\Settings;

use App\Helpers\SettingsHelper;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class SiteSettings extends Component
{
    use WithFileUploads;

    public string $activeTab = 'branding';

    public string $site_title = 'سامانه هوشمند مدیریتی';

    public ?string $site_description = null;

    public $logo_main;

    public $logo_admin;

    public $favicon;

    public ?string $existing_logo_main = null;

    public ?string $existing_logo_admin = null;

    public ?string $existing_favicon = null;

    public bool $allow_registration = true;

    public bool $email_verification_required = false;

    public bool $maintenance_mode = false;

    public string $mail_mailer = 'smtp';

    public string $mail_host = 'smtp.mailtrap.io';

    public string $mail_port = '2525';

    public ?string $mail_username = null;

    public ?string $mail_password = null;

    public bool $existing_mail_password = false;

    public ?string $contact_email = null;

    public ?string $contact_phone = null;

    public ?string $address = null;

    public function mount(): void
    {
        // deep-link منوها به تب مشخص (?tab=branding و…)
        $requestedTab = request()->query('tab');
        if (in_array($requestedTab, ['branding', 'security', 'mailing', 'contact', 'tools'], true)) {
            $this->activeTab = $requestedTab;
        }

        $this->site_title = (string) SettingsHelper::get('site_title', 'سامانه هوشمند مدیریتی');
        $this->site_description = SettingsHelper::get('site_description');
        $this->existing_logo_main = SettingsHelper::get('logo_main');
        $this->existing_logo_admin = SettingsHelper::get('logo_admin');
        $this->existing_favicon = SettingsHelper::get('favicon');
        $this->allow_registration = (bool) SettingsHelper::get('allow_registration', true);
        $this->email_verification_required = (bool) SettingsHelper::get('email_verification_required', false);
        $this->maintenance_mode = (bool) SettingsHelper::get('maintenance_mode', false);
        $this->mail_mailer = (string) SettingsHelper::get('mail_mailer', 'smtp');
        $this->mail_host = (string) SettingsHelper::get('mail_host', 'smtp.mailtrap.io');
        $this->mail_port = (string) SettingsHelper::get('mail_port', '2525');
        $this->mail_username = SettingsHelper::get('mail_username');
        $storedPassword = SettingsHelper::get('mail_password');
        $this->existing_mail_password = filled($storedPassword);
        $this->mail_password = null;
        $this->contact_email = SettingsHelper::get('contact_email');
        $this->contact_phone = SettingsHelper::get('contact_phone');
        $this->address = SettingsHelper::get('address');
    }

    public function changeTab(string $tabName): void
    {
        $this->activeTab = $tabName;
    }

    public function clearCache(): void
    {
        try {
            \Artisan::call('cache:clear');
            \Artisan::call('config:clear');
            \Artisan::call('view:clear');
            \Artisan::call('route:clear');

            ActivityLogger::log('update', 'تخلیه حافظه پنهان سیستم', 'settings');
            session()->flash('tools_success', 'حافظه پنهان سیستم با موفقیت تخلیه شد.');
        } catch (\Throwable $e) {
            session()->flash('tools_error', 'خطا در تخلیه کش: '.$e->getMessage());
        }
    }

    public function pruneExpiredRecords(): void
    {
        try {
            \Artisan::call('model:prune');
            ActivityLogger::log('update', 'پاک‌سازی رکوردهای منقضی', 'settings');
            session()->flash('tools_success', 'رکوردهای منقضی‌شده با موفقیت پاک‌سازی شدند.');
        } catch (\Throwable $e) {
            session()->flash('tools_error', 'خطا در پاک‌سازی: '.$e->getMessage());
        }
    }

    public function updatedFavicon(): void
    {
        if (! $this->favicon) {
            return;
        }

        $this->validateOnly('favicon', $this->fileValidationRules(), $this->validationMessages());
    }

    public function saveSettings(): void
    {
        $this->normalizeEmptyStrings();

        $this->validate($this->fileValidationRules(), $this->validationMessages());

        if ($this->logo_main) {
            $this->deleteStoredFile($this->existing_logo_main);
            $path = $this->logo_main->store('settings/logos', 'public');
            SettingsHelper::set('logo_main', $path, 'string');
            $this->existing_logo_main = $path;
            $this->logo_main = null;
        }

        if ($this->logo_admin) {
            $this->deleteStoredFile($this->existing_logo_admin);
            $path = $this->logo_admin->store('settings/logos', 'public');
            SettingsHelper::set('logo_admin', $path, 'string');
            $this->existing_logo_admin = $path;
            $this->logo_admin = null;
        }

        if ($this->favicon) {
            $this->deleteStoredFile($this->existing_favicon);
            $path = $this->favicon->store('settings/favicon', 'public');
            SettingsHelper::set('favicon', $path, 'string');
            $this->existing_favicon = $path;
            $this->favicon = null;
        }

        SettingsHelper::set('site_title', $this->site_title);
        SettingsHelper::set('site_description', $this->site_description);
        SettingsHelper::set('allow_registration', $this->allow_registration, 'boolean');
        SettingsHelper::set('email_verification_required', $this->email_verification_required, 'boolean');
        SettingsHelper::set('maintenance_mode', $this->maintenance_mode, 'boolean');
        SettingsHelper::set('mail_mailer', $this->mail_mailer);
        SettingsHelper::set('mail_host', $this->mail_host);
        SettingsHelper::set('mail_port', $this->mail_port);
        SettingsHelper::set('mail_username', $this->mail_username);

        if (filled($this->mail_password)) {
            SettingsHelper::set('mail_password', $this->mail_password);
        }
        SettingsHelper::set('contact_email', $this->contact_email);
        SettingsHelper::set('contact_phone', $this->contact_phone);
        SettingsHelper::set('address', $this->address);

        SettingsHelper::loadToConfig();

        try {
            SettingsHelper::syncMaintenanceMode();
        } catch (\Throwable $e) {
            report($e);
        }

        ActivityLogger::log('update', 'بروزرسانی تنظیمات سایت', 'settings');

        session()->flash('success', 'تغییرات پیکربندی با موفقیت ذخیره شد.');
    }

    private function normalizeEmptyStrings(): void
    {
        foreach (['site_description', 'contact_email', 'contact_phone', 'address', 'mail_username', 'mail_password', 'mail_host'] as $field) {
            if ($this->{$field} === '') {
                $this->{$field} = null;
            }
        }
    }

    private function fileValidationRules(): array
    {
        return [
            'site_title' => 'required|string|max:100',
            'site_description' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email',
            'contact_phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
            'mail_mailer' => 'required|in:smtp,sendmail,log,array',
            'mail_host' => 'nullable|string|max:255',
            'mail_port' => 'nullable|string|max:10',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:255',
            'logo_main' => 'nullable|image|max:1024',
            'logo_admin' => 'nullable|image|max:1024',
            'favicon' => [
                'nullable',
                'file',
                'max:1024',
                function (string $attribute, $value, \Closure $fail): void {
                    if (! $value) {
                        return;
                    }

                    $extension = strtolower((string) $value->getClientOriginalExtension());
                    $allowedExtensions = ['png', 'jpg', 'jpeg', 'ico', 'svg'];

                    if (in_array($extension, $allowedExtensions, true)) {
                        return;
                    }

                    $fail('فرمت فاویکون باید ICO، PNG، JPG یا SVG باشد.');
                },
            ],
        ];
    }

    private function validationMessages(): array
    {
        return [
            'site_title.required' => 'عنوان سایت الزامی است.',
            'contact_email.email' => 'فرمت ایمیل تماس صحیح نیست.',
            'favicon.max' => 'حجم فاویکون نباید بیشتر از ۱ مگابایت باشد.',
            'logo_main.max' => 'حجم لوگوی اصلی نباید بیشتر از ۱ مگابایت باشد.',
            'logo_admin.max' => 'حجم لوگوی ادمین نباید بیشتر از ۱ مگابایت باشد.',
        ];
    }

    private function deleteStoredFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public function render()
    {
        return view('livewire.admin.settings.site-settings')->layout('admin.layouts.master');
    }
}
