<?php

namespace App\Helpers;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class SettingsHelper
{
    public static function set($key, $value, $type = 'string')
    {
        if ($type === 'boolean') {
            $value = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        if ($value === null) {
            $value = '';
        }

        return Setting::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type]
        );
    }

    public static function get($key, $default = null)
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('settings')) {
            return $default;
        }

        $record = Setting::where('key', $key)->first();
        if (! $record) {
            return $default;
        }

        $value = $record->value;

        return match ($record->type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $value,
            'json' => is_string($value) ? json_decode($value, true) : $value,
            default => $value,
        };
    }

    public static function getLogoUrl($type = 'main', $default = null)
    {
        $key = match ($type) {
            'admin' => 'logo_admin',
            'favicon' => 'favicon',
            default => 'logo_main',
        };

        $path = self::get($key);

        if ($path && Storage::disk('public')->exists($path)) {
            return Storage::url($path);
        }

        if ($default) {
            return asset($default);
        }

        return asset('img/logo/logo11.png');
    }

    public static function loadToConfig(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('settings')) {
            return;
        }

        $settings = Setting::all();
        foreach ($settings as $setting) {
            config(['app.settings.'.$setting->key => self::get($setting->key)]);
        }

        self::applyMailConfig();
        \App\Services\Payment\PaymentSettings::applyToConfig();
        \App\Services\Sms\SmsSettings::applyToConfig();
    }

    public static function applyMailConfig(): void
    {
        if ($mailer = self::get('mail_mailer')) {
            config(['mail.default' => $mailer]);
        }

        $mailConfig = [];

        if (filled(self::get('mail_host'))) {
            $mailConfig['mail.mailers.smtp.host'] = self::get('mail_host');
        }

        if (filled(self::get('mail_port'))) {
            $mailConfig['mail.mailers.smtp.port'] = self::get('mail_port');
        }

        if (filled(self::get('mail_username'))) {
            $mailConfig['mail.mailers.smtp.username'] = self::get('mail_username');
        }

        if (filled(self::get('mail_password'))) {
            $mailConfig['mail.mailers.smtp.password'] = self::get('mail_password');
        }

        if ($mailConfig !== []) {
            config($mailConfig);
        }
    }

    public static function syncMaintenanceMode(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('settings')) {
            return;
        }

        $enabled = (bool) self::get('maintenance_mode', false);

        if ($enabled && ! app()->isDownForMaintenance()) {
            \Illuminate\Support\Facades\Artisan::call('down', [
                '--secret' => 'bypass-token-1234',
                '--render' => 'errors::503',
            ]);
        }

        if (! $enabled && app()->isDownForMaintenance()) {
            \Illuminate\Support\Facades\Artisan::call('up');
        }
    }
}
