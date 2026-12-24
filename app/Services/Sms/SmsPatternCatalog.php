<?php

namespace App\Services\Sms;

use App\Models\SmsPattern;

/**
 * Canonical SMS pattern catalog for Kouir Pardaz Arg.
 * Texts / Pattern IDs come from SMS.ir panel extract (database/data/smsir_panel_templates.php).
 */
class SmsPatternCatalog
{
    public const CAT_AUTH = 'auth';

    public const CAT_SOFTWARE = 'software_shop';

    public const CAT_HARDWARE = 'hardware_shop';

    public const CAT_CONSULTATION = 'consultation';

    public const CAT_SUPPORT = 'support';

    public const CAT_CUSTOMER = 'customer';

    public const CAT_ADMIN = 'admin_internal';

    /** @var array<string, array{label: string, example: string}> */
    private const VAR_META = [
        'CODE' => ['label' => 'کد تأیید', 'example' => '123456'],
        'NAME' => ['label' => 'نام', 'example' => 'علی'],
        'ORDER_NUMBER' => ['label' => 'شماره پیگیری', 'example' => 'O-123'],
        'AMOUNT' => ['label' => 'مبلغ', 'example' => '1000000'],
        'URL' => ['label' => 'مسیر لینک (بدون دامنه)', 'example' => 'quote/view/token'],
        'TRACKING_CODE' => ['label' => 'کد رهگیری', 'example' => '1234567890'],
        'EXPIRY_DATE' => ['label' => 'تاریخ انقضا', 'example' => '1405/01/01'],
        'DATE' => ['label' => 'تاریخ', 'example' => '1404/01/01'],
        'TIME' => ['label' => 'ساعت', 'example' => '10:00'],
        'TICKET_NUMBER' => ['label' => 'شماره تیکت', 'example' => 'T-123'],
        'DISCOUNT_CODE' => ['label' => 'کد تخفیف', 'example' => 'OFF10'],
    ];

    /** @return array<string, string> */
    public static function categories(): array
    {
        return [
            self::CAT_AUTH => 'احراز هویت و حساب کاربری',
            self::CAT_SOFTWARE => 'فروشگاه نرم‌افزار',
            self::CAT_HARDWARE => 'فروشگاه',
            self::CAT_CONSULTATION => 'مشاوره',
            self::CAT_SUPPORT => 'پشتیبانی و تیکت',
            self::CAT_CUSTOMER => 'حساب کاربری و مشتریان',
            self::CAT_ADMIN => 'اطلاع‌رسانی به مدیران',
        ];
    }

    /**
     * Events that already have send call-sites in the application.
     *
     * @return list<string>
     */
    public static function wiredEventKeys(): array
    {
        return [
            'auth.mobile_change',
            'software.phone_quote_issued',
            'consultation.request_registered',
            'consultation.request_confirmed',
            'consultation.schedule_set',
            'consultation.reminder',
            'consultation.schedule_changed',
            'consultation.cancelled',
            'consultation.completed',
        ];
    }

    /**
     * Map consultation NotificationService event → pattern event_key.
     */
    public static function consultationEventKey(string $consultationEvent): ?string
    {
        return match ($consultationEvent) {
            'reservation_created' => 'consultation.request_registered',
            'payment_confirmed' => 'consultation.request_confirmed',
            'reservation_confirmed' => 'consultation.schedule_set',
            'session_completed' => 'consultation.completed',
            'reminder_24h', 'reminder_1h' => 'consultation.reminder',
            'reservation_rescheduled' => 'consultation.schedule_changed',
            'reservation_cancelled' => 'consultation.cancelled',
            default => null,
        };
    }

    /**
     * @return array<string, array{template_id: int|null, title: string, smsir_category: string, approval: string, sample_text: string, variables: list<string>}>
     */
    public static function panelTemplates(): array
    {
        /** @var array<string, array{template_id: int|null, title: string, smsir_category: string, approval: string, sample_text: string, variables: list<string>}> $data */
        $data = require database_path('data/smsir_panel_templates.php');

        return $data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        $meta = [
            'auth.login_otp' => [self::CAT_AUTH, 'کد یک‌بارمصرف ورود به سامانه'],
            'auth.register_otp' => [self::CAT_AUTH, 'کد تأیید هنگام ثبت‌نام'],
            'auth.password_reset' => [self::CAT_AUTH, 'کد بازیابی رمز عبور'],
            'auth.mobile_change' => [self::CAT_AUTH, 'کد تأیید تغییر شماره موبایل در پنل کاربری'],
            'auth.mobile_verified' => [self::CAT_AUTH, 'اطلاع‌رسانی پس از تأیید موفق موبایل'],
            'software.order_registered' => [self::CAT_SOFTWARE, 'پس از ثبت سفارش نرم‌افزار'],
            'software.payment_success' => [self::CAT_SOFTWARE, 'پس از پرداخت موفق سفارش نرم‌افزار'],
            'software.payment_failed' => [self::CAT_SOFTWARE, 'پرداخت ناموفق سفارش نرم‌افزار'],
            'software.order_confirmed' => [self::CAT_SOFTWARE, 'تأیید سفارش نرم‌افزاری'],
            'software.license_ready' => [self::CAT_SOFTWARE, 'آماده‌شدن لایسنس سفارش'],
            'software.activation_info' => [self::CAT_SOFTWARE, 'اطلاع‌رسانی آماده‌بودن اطلاعات فعال‌سازی'],
            'software.license_expiring' => [self::CAT_SOFTWARE, 'یادآوری نزدیک‌بودن پایان اعتبار لایسنس'],
            'software.license_expired' => [self::CAT_SOFTWARE, 'اطلاع انقضای لایسنس'],
            'software.order_cancelled' => [self::CAT_SOFTWARE, 'لغو سفارش نرم‌افزار'],
            'software.phone_quote_issued' => [self::CAT_SOFTWARE, 'ارسال لینک پیش‌فاکتور تلفنی نرم‌افزار'],
            'hardware.order_registered' => [self::CAT_HARDWARE, 'ثبت سفارش فروشگاه'],
            'hardware.payment_success' => [self::CAT_HARDWARE, 'پرداخت موفق سفارش فروشگاه'],
            'hardware.payment_failed' => [self::CAT_HARDWARE, 'پرداخت ناموفق فروشگاه'],
            'hardware.order_confirmed' => [self::CAT_HARDWARE, 'تأیید سفارش توسط واحد فروش'],
            'hardware.order_processing' => [self::CAT_HARDWARE, 'آماده‌سازی سفارش فروشگاه'],
            'hardware.order_shipped' => [self::CAT_HARDWARE, 'ارسال مرسوله و کد رهگیری'],
            'hardware.order_delivered' => [self::CAT_HARDWARE, 'تحویل نهایی سفارش'],
            'hardware.order_cancelled' => [self::CAT_HARDWARE, 'لغو سفارش فروشگاه'],
            'hardware.return_registered' => [self::CAT_HARDWARE, 'ثبت درخواست مرجوعی'],
            'consultation.request_registered' => [self::CAT_CONSULTATION, 'ثبت درخواست مشاوره'],
            'consultation.request_confirmed' => [self::CAT_CONSULTATION, 'تأیید / قطعی‌شدن پس از پرداخت'],
            'consultation.schedule_set' => [self::CAT_CONSULTATION, 'اعلام تاریخ و ساعت جلسه'],
            'consultation.reminder' => [self::CAT_CONSULTATION, 'یادآوری زمان جلسه مشاوره'],
            'consultation.schedule_changed' => [self::CAT_CONSULTATION, 'تغییر زمان جلسه مشاوره'],
            'consultation.cancelled' => [self::CAT_CONSULTATION, 'لغو جلسه مشاوره'],
            'consultation.completed' => [self::CAT_CONSULTATION, 'اتمام جلسه مشاوره'],
            'support.ticket_registered' => [self::CAT_SUPPORT, 'ثبت درخواست پشتیبانی'],
            'support.ticket_answered' => [self::CAT_SUPPORT, 'پاسخ جدید روی تیکت'],
            'support.ticket_status_changed' => [self::CAT_SUPPORT, 'تغییر وضعیت تیکت'],
            'support.ticket_closed' => [self::CAT_SUPPORT, 'بسته شدن تیکت پشتیبانی'],
            'support.ticket_reopened' => [self::CAT_SUPPORT, 'باز شدن مجدد تیکت'],
            'customer.welcome' => [self::CAT_CUSTOMER, 'خوشامدگویی به مشتری جدید'],
            'customer.profile_updated' => [self::CAT_CUSTOMER, 'به‌روزرسانی اطلاعات حساب'],
            'customer.wallet_charge' => [self::CAT_CUSTOMER, 'شارژ کیف پول'],
            'customer.wallet_payment' => [self::CAT_CUSTOMER, 'کسر از کیف پول بابت سفارش'],
            'customer.discount_code' => [self::CAT_CUSTOMER, 'ارسال کد تخفیف اختصاصی (در انتظار ثبت در SMS.ir)'],
            'admin.new_software_order' => [self::CAT_ADMIN, 'اعلان مدیر برای سفارش نرم‌افزار (در انتظار ثبت در SMS.ir)'],
            'admin.new_hardware_order' => [self::CAT_ADMIN, 'اعلان مدیر برای سفارش فروشگاه (در انتظار ثبت در SMS.ir)'],
            'admin.new_consultation' => [self::CAT_ADMIN, 'اعلان مدیر برای رزرو مشاوره (در انتظار ثبت در SMS.ir)'],
            'admin.new_support_ticket' => [self::CAT_ADMIN, 'اعلان مدیر برای تیکت پشتیبانی (در انتظار ثبت در SMS.ir)'],
            'admin.new_payment' => [self::CAT_ADMIN, 'اعلان مدیر برای پرداخت جدید (در انتظار ثبت در SMS.ir)'],
            'nfc.payment_success_payer' => [self::CAT_CUSTOMER, 'پرداخت موفق کارت هوشمند برای پرداخت‌کننده'],
            'nfc.payment_success_owner' => [self::CAT_CUSTOMER, 'اطلاع پرداخت کارت هوشمند به دارنده کارت'],
            'nfc.payment_success_admin' => [self::CAT_ADMIN, 'اعلان مدیر برای پرداخت کارت هوشمند'],
        ];

        $panel = self::panelTemplates();
        $rows = [];

        foreach ($meta as $eventKey => [$category, $description]) {
            $panelRow = $panel[$eventKey] ?? null;
            if ($panelRow === null && str_starts_with($eventKey, 'nfc.')) {
                $panelRow = [
                    'template_id' => null,
                    'title' => $description,
                    'smsir_category' => 'NFC',
                    'approval' => 'pending',
                    'sample_text' => $description,
                    'variables' => ['NAME', 'AMOUNT', 'TRACKING_CODE', 'URL'],
                ];
            }
            if ($panelRow === null) {
                continue;
            }

            $approved = ($panelRow['approval'] ?? '') === 'approved' && filled($panelRow['template_id'] ?? null);
            $wired = in_array($eventKey, self::wiredEventKeys(), true);

            $variables = [];
            foreach ($panelRow['variables'] as $name) {
                $info = self::VAR_META[$name] ?? ['label' => $name, 'example' => ''];
                $variables[] = [
                    'name' => $name,
                    'label' => $info['label'],
                    'example' => $info['example'],
                ];
            }

            $rows[] = [
                'title' => $panelRow['title'],
                'slug' => str_replace('.', '-', $eventKey),
                'category' => $category,
                'event_key' => $eventKey,
                'description' => $description,
                'smsir_template_id' => $panelRow['template_id'],
                'sample_text' => $panelRow['sample_text'],
                'variables' => $variables,
                'delivery_mode' => SmsPattern::MODE_VERIFY,
                'approval_status' => $approved ? SmsPattern::APPROVAL_APPROVED : SmsPattern::APPROVAL_PENDING,
                // Only activate wired + approved patterns by default.
                'is_active' => $wired && $approved,
                'is_system' => true,
                'is_default_for_event' => true,
                'smsir_category' => $panelRow['smsir_category'] ?? null,
            ];
        }

        return $rows;
    }
}
