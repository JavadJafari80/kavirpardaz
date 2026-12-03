<?php

namespace Packages\Store\Database\Seeders;

use Packages\Settings\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * تنظیمات غیرمحرمانه فروشگاه سخت‌افزار (store_* و کلیدهای سازگاری hardware_*).
 */
class StoreSettingsSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $defaults = [
            'store_shop_title' => ['فروشگاه سخت‌افزار', 'string'],
            'store_reservation_ttl' => ['30', 'string'],
            'store_free_shipping_min' => ['', 'string'],
            'store_support_phone' => ['', 'string'],
            // سازگاری با UI قدیمی hardware
            'hardware_shop_title' => ['فروشگاه سخت‌افزار', 'string'],
            'hardware_reservation_ttl' => ['30', 'string'],
            'hardware_free_shipping_min' => ['', 'string'],
            'hardware_support_phone' => ['', 'string'],
        ];

        foreach ($defaults as $key => [$value, $type]) {
            if (Setting::query()->where('key', $key)->exists()) {
                continue;
            }

            Setting::query()->create([
                'key' => $key,
                'value' => $value,
                'type' => $type,
            ]);
        }
    }
}
