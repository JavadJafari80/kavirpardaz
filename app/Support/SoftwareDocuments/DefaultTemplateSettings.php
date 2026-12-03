<?php

namespace App\Support\SoftwareDocuments;

use Packages\Settings\Helpers\SettingsHelper;

class DefaultTemplateSettings
{
    public static function for(string $type): array
    {
        $isInvoice = $type === SoftwareDocumentType::INVOICE;

        return [
            'branding' => [
                'logo_path' => null,
                'stamp_path' => null,
                'signature_path' => null,
                'primary_color' => '#1E5A8A',
                'header_bg' => '#D6E6F2',
                'border_color' => '#333333',
                'text_color' => '#111111',
                'muted_color' => '#555555',
                'font_family' => 'Vazirmatn',
                'base_font_size' => 9,
                'title_font_size' => 16,
                'section_font_size' => 10,
                'line_height' => 1.45,
                'page_margin_mm' => 10,
                'section_gap_mm' => 3,
            ],
            'seller' => [
                'legal_name' => SettingsHelper::get('company_name', 'شرکت کویر پرداز ارگ'),
                'trade_name' => SettingsHelper::get('site_title', 'کویر پرداز ارگ'),
                'national_id' => SettingsHelper::get('tax_id', ''),
                'registration_no' => '',
                'economic_code' => '',
                'province' => '',
                'city' => '',
                'postal_code' => '',
                'phone' => SettingsHelper::get('contact_phone', ''),
                'fax' => '',
                'address' => SettingsHelper::get('address', ''),
                'website' => SettingsHelper::get('website', url('/')),
                'email' => SettingsHelper::get('contact_email', ''),
            ],
            'buyer_fields' => [
                'name' => true,
                'mobile' => true,
                'email' => true,
                'company' => true,
                'national_id' => true,
                'address' => true,
                'city' => false,
            ],
            'columns' => [
                'row' => true,
                'description' => true,
                'qty' => true,
                'unit_price' => true,
                'line_gross' => true,
                'discount_percent' => true,
                'discount_amount' => true,
                'line_net' => true,
                'tax' => true,
                'line_payable' => true,
            ],
            'bank' => [
                'intro' => 'در صورت تایید، مبلغ را به حساب زیر واریز نمایید.',
                'bank_name' => '',
                'account_number' => '',
                'card_number' => '',
                'iban' => '',
                'account_holder' => SettingsHelper::get('company_name', 'شرکت کویر پرداز ارگ'),
            ],
            'labels' => [
                'document_title' => $isInvoice ? 'فاکتور فروش کالا و خدمات' : 'پیش فاکتور فروش کالا و خدمات',
                'seller_section' => 'مشخصات فروشنده',
                'buyer_section' => 'مشخصات خریدار',
                'items_section' => 'مشخصات کالا یا خدمات مورد معامله',
                'terms_section' => $isInvoice ? 'توضیحات فاکتور' : 'توضیحات پیش فاکتور',
                'seller_stamp' => 'مهر و امضاء فروشنده',
                'buyer_stamp' => 'مهر و امضاء خریدار',
                'serial' => 'شماره سریال',
                'date' => 'تاریخ',
                'valid_until' => 'اعتبار پیش‌فاکتور',
                'currency' => 'ریال',
            ],
            'sections' => [
                ['key' => 'header', 'visible' => true],
                ['key' => 'seller', 'visible' => true],
                ['key' => 'buyer', 'visible' => true],
                ['key' => 'items', 'visible' => true],
                ['key' => 'bank', 'visible' => true],
                ['key' => 'stamp', 'visible' => true],
                ['key' => 'terms', 'visible' => true],
                ['key' => 'footer', 'visible' => true],
            ],
            'header' => [
                'show_logo' => true,
                'show_website' => true,
                'show_serial' => true,
                'show_date' => true,
                'show_valid_until' => ! $isInvoice,
            ],
            'footer' => [
                'text' => 'این سند به‌صورت سیستمی صادر شده است.',
            ],
            'terms_html' => '<ol style="margin:0;padding-right:18px;line-height:1.9;">'
                .'<li>پشتیبانی و آموزش طبق قرارداد فروش ارائه می‌شود.</li>'
                .'<li>فروش نرم‌افزار پس از تبدیل به فاکتور قطعی و غیرقابل استرداد است.</li>'
                .'<li>حقوق مالکیت معنوی نرم‌افزار متعلق به شرکت تولیدکننده است.</li>'
                .'</ol>',
            'advanced_css' => '',
        ];
    }
}
