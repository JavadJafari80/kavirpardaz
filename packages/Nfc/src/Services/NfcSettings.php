<?php

namespace Packages\Nfc\Services;

use Packages\Settings\Helpers\SettingsHelper;

class NfcSettings
{
    public static function enabled(): bool
    {
        return (bool) SettingsHelper::get('nfc_module_enabled', true);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return SettingsHelper::get('nfc_'.$key, $default);
    }

    public static function set(string $key, mixed $value, string $type = 'string'): void
    {
        SettingsHelper::set('nfc_'.$key, $value, $type);
    }

    public static function companyName(): string
    {
        $name = trim((string) self::get('company_name', ''));

        return $name !== '' ? $name : (string) SettingsHelper::get('site_title', 'کویر پرداز ارگ');
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'module_enabled' => true,
            'company_name' => 'کویر پرداز ارگ',
            'default_template' => 'modern-green',
            'default_color' => '#076E57',
            'payment_min' => 10000,
            'payment_max' => 500000000,
            'admin_mobile' => '',
            'receipt_title' => 'رسید پرداخت',
            'receipt_footer' => 'این رسید پس از تأیید قطعی پرداخت صادر شده است.',
            'show_contact' => true,
            'stats_enabled' => true,
            'sms_payer_text' => "پرداخت شما با موفقیت انجام شد.\nمبلغ: {amount} تومان\nشماره پیگیری: {tracking_code}\n{company_name}\nمشاهده رسید: {receipt_url}",
            'sms_owner_text' => "پرداخت جدید از طریق کارت هوشمند شما انجام شد.\nپرداخت‌کننده: {customer_name}\nمبلغ: {amount} تومان\nشماره پیگیری: {tracking_code}\nکارت: {card_name}\n{company_name}",
            'sms_admin_text' => "پرداخت NFC جدید.\nکارت: {card_name}\nپرداخت‌کننده: {customer_name}\nمبلغ: {amount} تومان\nپیگیری: {tracking_code}",
        ];
    }
}
