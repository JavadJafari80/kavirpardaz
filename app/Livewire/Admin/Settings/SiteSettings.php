<?php

namespace App\Livewire\Admin\Settings;

use Packages\Settings\Helpers\SettingsHelper;
use App\Services\ActivityLogger;
use App\Services\Admin\CoreMaintenanceService;
use App\Services\Payment\GatewayManager;
use App\Services\Payment\PaymentSettings;
use App\Services\Sms\SmsSender;
use App\Services\Sms\SmsSettings;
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

    public ?string $contact_phone_2 = null;

    public ?string $contact_whatsapp = null;

    public ?string $contact_bale = null;

    public ?string $address = null;

    public ?string $working_hours = null;

    public ?string $trust_enamad_url = null;

    public ?string $trust_zarinpal_url = null;

    public ?string $trust_samandehi_url = null;

    public string $payment_active_gateway = PaymentSettings::GATEWAY_SANDBOX;

    public bool $payment_gateway_sandbox_enabled = true;

    public bool $payment_gateway_zarinpal_enabled = false;

    public bool $payment_gateway_sadad_enabled = false;

    public ?string $payment_zarinpal_merchant_id = null;

    public bool $payment_zarinpal_sandbox = true;

    public string $payment_zarinpal_currency = 'IRR';

    public string $payment_currency_software = 'IRR';

    public string $payment_currency_store = 'IRT';

    public string $payment_currency_consultation = 'IRT';

    public string $payment_currency_wallet = 'IRT';

    public string $payment_currency_education = 'IRT';

    public string $payment_currency_hardware = 'IRT';

    public string $payment_currency_nfc = 'IRT';

    public bool $sms_enabled = false;

    public string $sms_provider = SmsSettings::PROVIDER_SMSIR;

    public ?string $sms_smsir_api_key = null;

    public bool $existing_sms_api_key = false;

    public ?string $sms_smsir_line_number = null;

    public string $sms_test_mobile = '';

    /** @var array{ok: bool, status: string, label: string, detail: string, link: string, target: string}|null */
    public ?array $storageLinkStatus = null;

    /** @var array{npm: ?string, package_json: bool, node_modules: bool, label: string, detail: string}|null */
    public ?array $npmBuildStatus = null;

    public string $toolsOutput = '';

    public string $selectedSeeder = \Database\Seeders\DatabaseSeeder::class;

    public function mount(): void
    {
        // deep-link منوها به تب مشخص (?tab=branding و…)
        $requestedTab = request()->query('tab');
        if (in_array($requestedTab, ['branding', 'security', 'mailing', 'contact', 'payment', 'sms', 'tools'], true)) {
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
        $this->contact_phone_2 = SettingsHelper::get('contact_phone_2');
        $this->contact_whatsapp = SettingsHelper::get('contact_whatsapp');
        $this->contact_bale = SettingsHelper::get('contact_bale');
        $this->address = SettingsHelper::get('address');
        $this->working_hours = SettingsHelper::get('working_hours');
        $this->trust_enamad_url = SettingsHelper::get('trust_enamad_url');
        $this->trust_zarinpal_url = SettingsHelper::get('trust_zarinpal_url');
        $this->trust_samandehi_url = SettingsHelper::get('trust_samandehi_url');

        $this->payment_active_gateway = (string) SettingsHelper::get(
            'payment_active_gateway',
            PaymentSettings::activeGateway()
        );
        $this->payment_gateway_sandbox_enabled = PaymentSettings::isEnabled(PaymentSettings::GATEWAY_SANDBOX);
        $this->payment_gateway_zarinpal_enabled = PaymentSettings::isEnabled(PaymentSettings::GATEWAY_ZARINPAL);
        $this->payment_gateway_sadad_enabled = PaymentSettings::isEnabled(PaymentSettings::GATEWAY_SADAD);
        $this->payment_zarinpal_merchant_id = SettingsHelper::get(
            'payment_zarinpal_merchant_id',
            config('payment.zarinpal.merchant_id')
        );
        $this->payment_zarinpal_sandbox = (bool) SettingsHelper::get(
            'payment_zarinpal_sandbox',
            (bool) config('payment.zarinpal.sandbox', true)
        );
        $this->payment_zarinpal_currency = (string) SettingsHelper::get(
            'payment_zarinpal_currency',
            (string) config('payment.zarinpal.currency', 'IRR')
        );
        $this->payment_currency_software = $this->storedCurrency('payment_currency_software', 'IRR');
        $this->payment_currency_store = $this->storedCurrency('payment_currency_store', 'IRT');
        $this->payment_currency_consultation = $this->storedCurrency('payment_currency_consultation', 'IRT');
        $this->payment_currency_wallet = $this->storedCurrency('payment_currency_wallet', 'IRT');
        $this->payment_currency_education = $this->storedCurrency('payment_currency_education', 'IRT');
        $this->payment_currency_hardware = $this->storedCurrency('payment_currency_hardware', 'IRT');
        $this->payment_currency_nfc = $this->storedCurrency('payment_currency_nfc', 'IRT');

        $this->sms_enabled = (bool) SettingsHelper::get('sms_enabled', (bool) config('sms.enabled', false));
        $this->sms_provider = (string) SettingsHelper::get('sms_provider', SmsSettings::provider());
        $this->existing_sms_api_key = SmsSettings::hasStoredApiKey();
        $this->sms_smsir_api_key = null;
        $this->sms_smsir_line_number = SettingsHelper::get(
            'sms_smsir_line_number',
            config('sms.smsir.line_number')
        );
        $this->sms_test_mobile = (string) (SettingsHelper::get('contact_phone') ?? '');
        $this->refreshStorageLinkStatus();
        $this->refreshNpmBuildStatus();
    }

    public function changeTab(string $tabName): void
    {
        $this->activeTab = $tabName;

        if ($tabName === 'tools') {
            $this->refreshStorageLinkStatus();
            $this->refreshNpmBuildStatus();
        }
    }

    public function refreshStorageLinkStatus(): void
    {
        $this->storageLinkStatus = app(CoreMaintenanceService::class)->storageLinkStatus();
    }

    public function refreshNpmBuildStatus(): void
    {
        $this->npmBuildStatus = app(CoreMaintenanceService::class)->npmBuildStatus();
    }

    public function ensureStorageLink(): void
    {
        $result = app(CoreMaintenanceService::class)->ensureStorageLink();
        $this->storageLinkStatus = $result['status'];
        $this->flashToolResult($result, 'بررسی/ساخت لینک storage');
    }

    public function clearCache(): void
    {
        $result = app(CoreMaintenanceService::class)->clearCaches();
        $this->flashToolResult($result, 'تخلیه حافظه پنهان سیستم');
    }

    public function optimizeApplication(): void
    {
        $result = app(CoreMaintenanceService::class)->optimize();
        $this->flashToolResult($result, 'بهینه‌سازی سیستم');
    }

    public function runMigrations(): void
    {
        $result = app(CoreMaintenanceService::class)->runMigrations();
        $this->flashToolResult($result, 'اجرای مایگریشن‌ها');
    }

    public function runMigrateFresh(): void
    {
        $result = app(CoreMaintenanceService::class)->runMigrateFresh(false);
        $this->flashToolResult($result, 'اجرای migrate:fresh');
    }

    public function runMigrateFreshSeed(): void
    {
        $result = app(CoreMaintenanceService::class)->runMigrateFresh(true);
        $this->flashToolResult($result, 'اجرای migrate:fresh --seed');
    }

    public function showMigrationStatus(): void
    {
        $result = app(CoreMaintenanceService::class)->migrationStatus();
        $this->flashToolResult($result, 'وضعیت مایگریشن‌ها');
    }

    public function runSelectedSeeder(): void
    {
        $result = app(CoreMaintenanceService::class)->runSeeder($this->selectedSeeder);
        $this->flashToolResult($result, 'اجرای سیدر');
    }

    public function pruneExpiredRecords(): void
    {
        $result = app(CoreMaintenanceService::class)->pruneExpired();
        $this->flashToolResult($result, 'پاک‌سازی رکوردهای منقضی');
    }

    public function discoverPackages(): void
    {
        $result = app(CoreMaintenanceService::class)->discoverPackages();
        $this->flashToolResult($result, 'کشف پکیج‌ها');
    }

    public function runNpmBuild(): void
    {
        $result = app(CoreMaintenanceService::class)->runNpmBuild();
        $this->npmBuildStatus = app(CoreMaintenanceService::class)->npmBuildStatus();
        $this->flashToolResult($result, 'اجرای npm run build');
    }

    /**
     * @param  array{ok: bool, message: string, output?: string}  $result
     */
    private function flashToolResult(array $result, string $activityLabel): void
    {
        $output = trim((string) ($result['output'] ?? ''));
        $this->toolsOutput = $output !== '' ? $output : (string) $result['message'];

        if ($result['ok']) {
            ActivityLogger::log('update', $activityLabel, 'settings');
            session()->flash('tools_success', $result['message']);

            return;
        }

        session()->flash('tools_error', $result['message']);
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
        SettingsHelper::set('contact_phone_2', $this->contact_phone_2);
        SettingsHelper::set('contact_whatsapp', $this->contact_whatsapp);
        SettingsHelper::set('contact_bale', $this->contact_bale);
        SettingsHelper::set('address', $this->address);
        SettingsHelper::set('working_hours', $this->working_hours);
        SettingsHelper::set('trust_enamad_url', $this->trust_enamad_url);
        SettingsHelper::set('trust_zarinpal_url', $this->trust_zarinpal_url);
        SettingsHelper::set('trust_samandehi_url', $this->trust_samandehi_url);

        SettingsHelper::set('payment_active_gateway', $this->payment_active_gateway);
        SettingsHelper::set('payment_gateway_sandbox_enabled', $this->payment_gateway_sandbox_enabled, 'boolean');
        SettingsHelper::set('payment_gateway_zarinpal_enabled', $this->payment_gateway_zarinpal_enabled, 'boolean');
        SettingsHelper::set('payment_gateway_sadad_enabled', $this->payment_gateway_sadad_enabled, 'boolean');
        SettingsHelper::set('payment_zarinpal_merchant_id', $this->payment_zarinpal_merchant_id);
        SettingsHelper::set('payment_zarinpal_sandbox', $this->payment_zarinpal_sandbox, 'boolean');
        SettingsHelper::set('payment_zarinpal_currency', $this->payment_zarinpal_currency);
        SettingsHelper::set('payment_currency_software', $this->payment_currency_software);
        SettingsHelper::set('payment_currency_store', $this->payment_currency_store);
        SettingsHelper::set('payment_currency_consultation', $this->payment_currency_consultation);
        SettingsHelper::set('payment_currency_wallet', $this->payment_currency_wallet);
        SettingsHelper::set('payment_currency_education', $this->payment_currency_education);
        SettingsHelper::set('payment_currency_hardware', $this->payment_currency_hardware);
        SettingsHelper::set('payment_currency_nfc', $this->payment_currency_nfc);

        SettingsHelper::set('sms_enabled', $this->sms_enabled, 'boolean');
        SettingsHelper::set('sms_provider', $this->sms_provider);
        if (filled($this->sms_smsir_api_key)) {
            SettingsHelper::set('sms_smsir_api_key', $this->sms_smsir_api_key);
            $this->existing_sms_api_key = true;
            $this->sms_smsir_api_key = null;
        }
        SettingsHelper::set('sms_smsir_line_number', $this->sms_smsir_line_number);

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
        foreach ([
            'site_description',
            'contact_email',
            'contact_phone',
            'contact_phone_2',
            'contact_whatsapp',
            'contact_bale',
            'address',
            'working_hours',
            'trust_enamad_url',
            'trust_zarinpal_url',
            'trust_samandehi_url',
            'mail_username',
            'mail_password',
            'mail_host',
            'payment_zarinpal_merchant_id',
            'sms_smsir_api_key',
            'sms_smsir_line_number',
        ] as $field) {
            if ($this->{$field} === '') {
                $this->{$field} = null;
            }
        }
    }

    public function sendTestSms(): void
    {
        $this->validate([
            'sms_test_mobile' => ['required', 'regex:/^09\d{9}$/'],
        ], [
            'sms_test_mobile.required' => 'شماره موبایل تست الزامی است.',
            'sms_test_mobile.regex' => 'شماره موبایل باید با فرمت 09xxxxxxxxx باشد.',
        ]);

        // Ensure latest form values are applied for this request before sending.
        SettingsHelper::set('sms_enabled', $this->sms_enabled, 'boolean');
        SettingsHelper::set('sms_provider', $this->sms_provider);
        if (filled($this->sms_smsir_api_key)) {
            SettingsHelper::set('sms_smsir_api_key', $this->sms_smsir_api_key);
            $this->existing_sms_api_key = true;
            $this->sms_smsir_api_key = null;
        }
        SettingsHelper::set('sms_smsir_line_number', $this->sms_smsir_line_number);
        SettingsHelper::loadToConfig();

        $result = app(SmsSender::class)->send(
            (string) $this->sms_test_mobile,
            'پیامک آزمایشی از '.((string) SettingsHelper::get('site_title', config('app.name')))
        );

        if ($result->success) {
            session()->flash('sms_test_success', $result->message.($result->messageId ? ' (شناسه: '.$result->messageId.')' : ''));
        } else {
            session()->flash('sms_test_error', $result->message);
        }
    }

    private function fileValidationRules(): array
    {
        $gatewayKeys = implode(',', array_keys(app(GatewayManager::class)->registered()));

        return [
            'site_title' => 'required|string|max:100',
            'site_description' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email',
            'contact_phone' => 'nullable|string|max:40',
            'contact_phone_2' => 'nullable|string|max:40',
            'contact_whatsapp' => 'nullable|url|max:255',
            'contact_bale' => 'nullable|url|max:255',
            'address' => 'nullable|string|max:500',
            'working_hours' => 'nullable|string|max:120',
            'trust_enamad_url' => 'nullable|url|max:500',
            'trust_zarinpal_url' => 'nullable|url|max:500',
            'trust_samandehi_url' => 'nullable|url|max:500',
            'mail_mailer' => 'required|in:smtp,sendmail,log,array',
            'mail_host' => 'nullable|string|max:255',
            'mail_port' => 'nullable|string|max:10',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:255',
            'payment_active_gateway' => [
                'required',
                'in:'.$gatewayKeys,
                function (string $attribute, $value, \Closure $fail): void {
                    $enabledMap = [
                        PaymentSettings::GATEWAY_SANDBOX => $this->payment_gateway_sandbox_enabled,
                        PaymentSettings::GATEWAY_ZARINPAL => $this->payment_gateway_zarinpal_enabled,
                        PaymentSettings::GATEWAY_SADAD => $this->payment_gateway_sadad_enabled,
                    ];

                    if (! ($enabledMap[$value] ?? false)) {
                        $fail('درگاه فعال باید از میان درگاه‌های فعال‌شده انتخاب شود.');
                    }

                    if ($value === PaymentSettings::GATEWAY_ZARINPAL && ! filled($this->payment_zarinpal_merchant_id)) {
                        $fail('برای فعال‌سازی زرین‌پال به‌عنوان درگاه پیش‌فرض، مرچنت‌آیدی الزامی است.');
                    }
                },
            ],
            'payment_zarinpal_merchant_id' => [
                'nullable',
                'string',
                'max:64',
                function (string $attribute, $value, \Closure $fail): void {
                    if (! $this->payment_gateway_zarinpal_enabled) {
                        return;
                    }

                    if (! filled($value)) {
                        $fail('با فعال بودن زرین‌پال، مرچنت‌آیدی الزامی است.');
                    }
                },
            ],
            'payment_zarinpal_currency' => 'required|in:IRR,IRT',
            'payment_currency_software' => 'required|in:IRR,IRT',
            'payment_currency_store' => 'required|in:IRR,IRT',
            'payment_currency_consultation' => 'required|in:IRR,IRT',
            'payment_currency_wallet' => 'required|in:IRR,IRT',
            'payment_currency_education' => 'required|in:IRR,IRT',
            'payment_currency_hardware' => 'required|in:IRR,IRT',
            'payment_currency_nfc' => 'required|in:IRR,IRT',
            'sms_provider' => 'required|in:'.implode(',', array_keys(SmsSettings::PROVIDER_LABELS)),
            'sms_smsir_api_key' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, $value, \Closure $fail): void {
                    if (! $this->sms_enabled || $this->sms_provider !== SmsSettings::PROVIDER_SMSIR) {
                        return;
                    }

                    if (! filled($value) && ! $this->existing_sms_api_key) {
                        $fail('با فعال بودن sms.ir، API Key الزامی است.');
                    }
                },
            ],
            'sms_smsir_line_number' => [
                'nullable',
                'string',
                'max:32',
                function (string $attribute, $value, \Closure $fail): void {
                    if (! $this->sms_enabled || $this->sms_provider !== SmsSettings::PROVIDER_SMSIR) {
                        return;
                    }

                    if (! filled($value)) {
                        $fail('با فعال بودن sms.ir، شماره خط ارسال الزامی است.');
                    }
                },
            ],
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
            'contact_whatsapp.url' => 'لینک واتساپ باید یک آدرس معتبر باشد (مثلاً https://wa.me/98...).',
            'contact_bale.url' => 'لینک بله باید یک آدرس معتبر باشد.',
            'trust_enamad_url.url' => 'لینک نماد اعتماد باید یک آدرس معتبر باشد.',
            'trust_zarinpal_url.url' => 'لینک نماد زرین‌پال باید یک آدرس معتبر باشد.',
            'trust_samandehi_url.url' => 'لینک نماد ساماندهی باید یک آدرس معتبر باشد.',
            'payment_active_gateway.required' => 'انتخاب درگاه فعال الزامی است.',
            'payment_active_gateway.in' => 'درگاه انتخاب‌شده معتبر نیست.',
            'payment_zarinpal_currency.in' => 'واحد پولی زرین‌پال باید ریال یا تومان باشد.',
            'payment_currency_software.in' => 'واحد پولی فروش نرم‌افزار باید ریال یا تومان باشد.',
            'payment_currency_store.in' => 'واحد پولی فروشگاه باید ریال یا تومان باشد.',
            'payment_currency_consultation.in' => 'واحد پولی مشاوره باید ریال یا تومان باشد.',
            'payment_currency_wallet.in' => 'واحد پولی کیف پول باید ریال یا تومان باشد.',
            'payment_currency_education.in' => 'واحد پولی آموزش باید ریال یا تومان باشد.',
            'payment_currency_hardware.in' => 'واحد پولی سخت‌افزار باید ریال یا تومان باشد.',
            'sms_provider.required' => 'انتخاب ارائه‌دهنده پیامک الزامی است.',
            'favicon.max' => 'حجم فاویکون نباید بیشتر از ۱ مگابایت باشد.',
            'logo_main.max' => 'حجم لوگوی اصلی نباید بیشتر از ۱ مگابایت باشد.',
            'logo_admin.max' => 'حجم لوگوی ادمین نباید بیشتر از ۱ مگابایت باشد.',
        ];
    }

    private function storedCurrency(string $key, string $default): string
    {
        $value = (string) SettingsHelper::get($key, $default);

        return in_array($value, ['IRR', 'IRT'], true) ? $value : $default;
    }

    private function deleteStoredFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public function render()
    {
        return view('livewire.admin.settings.site-settings', [
            'paymentGateways' => app(GatewayManager::class)->registered(),
            'smsProviders' => SmsSettings::PROVIDER_LABELS,
            'availableSeeders' => app(CoreMaintenanceService::class)->availableSeeders(),
        ])->layout('admin.layouts.master');
    }
}


