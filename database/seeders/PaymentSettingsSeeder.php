<?php

namespace Database\Seeders;

use Packages\Settings\Models\Setting;
use App\Services\Payment\PaymentSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * تنظیمات غیرمحرمانه درگاه پرداخت — بدون Merchant ID / کلیدهای بانکی.
 */
class PaymentSettingsSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $defaults = [
            'payment_active_gateway' => [PaymentSettings::GATEWAY_SANDBOX, 'string'],
            PaymentSettings::enabledKey(PaymentSettings::GATEWAY_SANDBOX) => ['1', 'boolean'],
            PaymentSettings::enabledKey(PaymentSettings::GATEWAY_ZARINPAL) => ['0', 'boolean'],
            PaymentSettings::enabledKey(PaymentSettings::GATEWAY_SADAD) => ['0', 'boolean'],
            'payment_zarinpal_sandbox' => ['1', 'boolean'],
            'payment_zarinpal_currency' => ['IRR', 'string'],
            'payment_currency_software' => ['IRR', 'string'],
            'payment_currency_store' => ['IRT', 'string'],
            'payment_currency_consultation' => ['IRT', 'string'],
            'payment_currency_wallet' => ['IRT', 'string'],
            'payment_currency_education' => ['IRT', 'string'],
            'payment_currency_hardware' => ['IRT', 'string'],
            'payment_currency_nfc' => ['IRT', 'string'],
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
