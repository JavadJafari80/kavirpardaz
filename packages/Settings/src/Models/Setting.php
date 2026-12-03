<?php

namespace Packages\Settings\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type'];

    protected static function booted(): void
    {
        $forget = static function () {
            \Packages\Settings\Helpers\SettingsHelper::forgetMemo();
        };

        static::saved($forget);
        static::deleted($forget);
    }

    public static function set(string $key, $value, string $type = 'string'): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value, 'type' => $type]);
    }

    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }
}
