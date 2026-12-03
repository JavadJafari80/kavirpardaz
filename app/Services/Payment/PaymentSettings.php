<?php

namespace App\Services\Payment;

use Packages\Settings\Helpers\SettingsHelper;
use Packages\Settings\Models\Setting;
use Illuminate\Support\Facades\Schema;

/**
 * Site-settings-driven payment gateway configuration.
 * DB values override env/config so admins can switch gateways without redeploy.
 */
class PaymentSettings
{
    public const GATEWAY_SANDBOX = 'sandbox';

    public const GATEWAY_ZARINPAL = 'zarinpal';

    public const GATEWAY_SADAD = 'sadad';

    /** @var array<string, string> */
    public const GATEWAY_LABELS = [
        self::GATEWAY_SANDBOX => 'آزمایشی (Sandbox)',
        self::GATEWAY_ZARINPAL => 'زرین‌پال',
        self::GATEWAY_SADAD => 'سداد (بانک ملی)',
    ];

    public static function applyToConfig(): void
    {
        $active = SettingsHelper::get('payment_active_gateway');
        if (is_string($active) && $active !== '' && isset(self::GATEWAY_LABELS[$active])) {
            config(['payment.default_gateway' => $active]);
        }

        $merchantId = SettingsHelper::get('payment_zarinpal_merchant_id');
        if (filled($merchantId)) {
            config(['payment.zarinpal.merchant_id' => $merchantId]);
        }

        if (SettingsHelper::get('payment_zarinpal_sandbox') !== null) {
            config(['payment.zarinpal.sandbox' => (bool) SettingsHelper::get('payment_zarinpal_sandbox', true)]);
        }

        $currency = SettingsHelper::get('payment_zarinpal_currency');
        if (is_string($currency) && in_array($currency, ['IRR', 'IRT'], true)) {
            config(['payment.zarinpal.currency' => $currency]);
        }
    }

    public static function activeGateway(): string
    {
        $active = (string) config('payment.default_gateway', self::GATEWAY_SANDBOX);

        return isset(self::GATEWAY_LABELS[$active]) ? $active : self::GATEWAY_SANDBOX;
    }

    public static function isEnabled(string $gateway): bool
    {
        if (! Schema::hasTable('settings')) {
            return true;
        }

        $record = Setting::query()->where('key', self::enabledKey($gateway))->first();

        // Until an admin saves payment settings, keep sandbox + the env default usable.
        if (! $record) {
            if ($gateway === self::GATEWAY_SANDBOX) {
                return true;
            }

            return $gateway === (string) config('payment.default_gateway', self::GATEWAY_SANDBOX);
        }

        return filter_var($record->value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function enabledKey(string $gateway): string
    {
        return 'payment_gateway_'.$gateway.'_enabled';
    }

    /**
     * Gateways that are both registered and enabled in settings.
     *
     * @return array<string, string> name => label
     */
    public static function selectableGateways(): array
    {
        $registered = app(GatewayManager::class)->registered();
        $out = [];

        foreach ($registered as $name => $label) {
            if (self::isEnabled($name)) {
                $out[$name] = $label;
            }
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    public static function allGatewayLabels(): array
    {
        return self::GATEWAY_LABELS;
    }
}
