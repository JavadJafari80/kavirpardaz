<?php

namespace Packages\Settings\Helpers;

use Packages\Settings\Models\Setting;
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

        $saved = Setting::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type]
        );
        self::forgetMemo();

        return $saved;
    }

    public static function forgetMemo(): void
    {
        if (app()->bound('kpa.settings.memo')) {
            app()->forgetInstance('kpa.settings.memo');
        }
    }

    public static function get($key, $default = null)
    {
        $record = app()->runningUnitTests()
            ? self::freshRecord($key)
            : self::memo()->get($key);

        if (! $record) {
            return $default;
        }

        return self::castRecord($record);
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
        foreach (self::bootRows() as $setting) {
            config(['app.settings.'.$setting->key => self::castRecord($setting)]);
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

    private static function bootRows()
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('settings')) {
            return collect();
        }

        if (app()->runningUnitTests()) {
            return Setting::all();
        }

        return self::memo();
    }

    private static function memo()
    {
        if (app()->bound('kpa.settings.memo')) {
            return app('kpa.settings.memo');
        }

        $rows = \Illuminate\Support\Facades\Schema::hasTable('settings')
            ? Setting::query()->get()->keyBy('key')
            : collect();
        app()->instance('kpa.settings.memo', $rows);

        return $rows;
    }

    private static function freshRecord(string $key): ?Setting
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('settings')) {
            return null;
        }

        return Setting::query()->where('key', $key)->first();
    }

    private static function castRecord(Setting $record): mixed
    {
        return match ($record->type) {
            'boolean' => filter_var($record->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $record->value,
            'json' => is_string($record->value) ? json_decode($record->value, true) : $record->value,
            default => $record->value,
        };
    }
}
