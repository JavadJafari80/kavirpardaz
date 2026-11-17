<?php

/**
 * پیکربندی ماژول مشاوره — مقادیر عملیاتی در جدول settings (پنل مدیریت) هستند.
 * اطلاعات حساس ارائه‌دهنده پیامکی فقط از محیط امن (.env) خوانده می‌شود.
 */
return [
    // اتصال آینده به پنل پیامکی — رمز از env، هرگز در دیتابیس متن ساده
    'sms' => [
        'provider' => env('CONSULTATION_SMS_PROVIDER', ''),
        'api_key_env' => env('CONSULTATION_SMS_API_KEY', 'CONSULTATION_SMS_API_KEY'),
        'sender_number' => env('CONSULTATION_SMS_SENDER', ''),
    ],

    // رخدادهایی که یادآوری زمان‌دار برایشان ارسال می‌شود
    'reminders' => [
        'before_hours' => [24, 1],
    ],
];
