<?php

namespace App\Services\Sms;

use Packages\Settings\Helpers\SettingsHelper;
use Packages\Settings\Models\Setting;
use Illuminate\Support\Facades\Schema;

/**
 * Site-settings-driven SMS configuration (sms.ir and future providers).
 */
class SmsSettings
{
    public const PROVIDER_SMSIR = 'smsir';

    public const PROVIDER_LOG = 'log';

    /** @var array<string, string> */
    public const PROVIDER_LABELS = [
        self::PROVIDER_SMSIR => 'SMS.ir',
        self::PROVIDER_LOG => 'لاگ (تست بدون ارسال واقعی)',
    ];

    public static function applyToConfig(): void
    {
        if (SettingsHelper::get('sms_enabled') !== null) {
            config(['sms.enabled' => (bool) SettingsHelper::get('sms_enabled', false)]);
        }

        $provider = SettingsHelper::get('sms_provider');
        if (is_string($provider) && isset(self::PROVIDER_LABELS[$provider])) {
            config(['sms.default' => $provider]);
        }

        $apiKey = SettingsHelper::get('sms_smsir_api_key');
        if (filled($apiKey)) {
            config(['sms.smsir.api_key' => $apiKey]);
        }

        $line = SettingsHelper::get('sms_smsir_line_number');
        if (filled($line)) {
            config(['sms.smsir.line_number' => $line]);
        }
    }

    public static function isEnabled(): bool
    {
        return (bool) config('sms.enabled', false);
    }

    public static function provider(): string
    {
        $provider = (string) config('sms.default', self::PROVIDER_SMSIR);

        return isset(self::PROVIDER_LABELS[$provider]) ? $provider : self::PROVIDER_SMSIR;
    }

    public static function apiKey(): string
    {
        return trim((string) config('sms.smsir.api_key', ''));
    }

    public static function lineNumber(): string
    {
        return trim((string) (config('sms.smsir.line_number') ?? ''));
    }

    public static function isConfigured(): bool
    {
        if (! self::isEnabled()) {
            return false;
        }

        return match (self::provider()) {
            self::PROVIDER_LOG => true,
            self::PROVIDER_SMSIR => self::apiKey() !== '' && self::lineNumber() !== '',
            default => false,
        };
    }

    public static function hasStoredApiKey(): bool
    {
        if (! Schema::hasTable('settings')) {
            return filled(config('sms.smsir.api_key'));
        }

        $record = Setting::query()->where('key', 'sms_smsir_api_key')->first();

        return ($record && filled($record->value)) || filled(config('sms.smsir.api_key'));
    }
}
