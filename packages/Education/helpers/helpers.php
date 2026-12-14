<?php

use Packages\Education\Contracts\Sellable;

if (! function_exists('education_money')) {
    function education_money(Sellable|string|int|float|null $amount): string
    {
        if ($amount instanceof Sellable) {
            $amount = app(\Packages\Education\Services\EducationPriceService::class)->current($amount);
        }

        return number_format((float) $amount).' تومان';
    }
}

if (! function_exists('education_ini_bytes')) {
    function education_ini_bytes(string|false $value): int
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0' || $value === '-1') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (float) $value;

        return (int) match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }
}

if (! function_exists('education_php_upload_kilobytes')) {
    /**
     * کوچک‌ترین سقف مثبت upload_max_filesize و post_max_size.
     * صفر یعنی PHP برای آن مورد سقفی نگذاشته است.
     */
    function education_php_upload_kilobytes(): ?int
    {
        $limits = [];
        foreach (['upload_max_filesize', 'post_max_size'] as $key) {
            $bytes = education_ini_bytes(ini_get($key));
            if ($bytes > 0) {
                $limits[] = (int) floor($bytes / 1024);
            }
        }

        return $limits === [] ? null : min($limits);
    }
}

if (! function_exists('education_upload_max_kilobytes')) {
    function education_upload_max_kilobytes(): int
    {
        $configured = max(1, (int) config('education.upload.max_kilobytes', 512000));
        $php = education_php_upload_kilobytes();
        if ($php === null) {
            return $configured;
        }

        $reserve = min(1024, max(64, (int) floor($php / 10)));

        return min($configured, max(1, $php - $reserve));
    }
}

if (! function_exists('education_upload_limit_label')) {
    function education_upload_limit_label(): string
    {
        $kilobytes = education_upload_max_kilobytes();
        if ($kilobytes >= 1024) {
            $megabytes = $kilobytes / 1024;
            $rounded = abs($megabytes - round($megabytes)) < 0.05
                ? (string) (int) round($megabytes)
                : rtrim(rtrim(number_format($megabytes, 1, '.', ''), '0'), '.');

            return $rounded.' مگابایت';
        }

        return $kilobytes.' کیلوبایت';
    }
}

if (! function_exists('education_upload_too_large_message')) {
    function education_upload_too_large_message(): string
    {
        return 'حجم ویدیو بیشتر از سقف مجاز '.education_upload_limit_label().' است و ذخیره نشد.';
    }
}

if (! function_exists('education_upload_missing_message')) {
    function education_upload_missing_message(): string
    {
        return 'برای انتشار، فایل ویدیو را انتخاب کنید و تا تمام شدن بارگذاری صبر کنید.';
    }
}

if (! function_exists('education_upload_failed_message')) {
    function education_upload_failed_message(): string
    {
        return 'آپلود ویدیو به سرور نرسید. سقف مجاز '.education_upload_limit_label().' است. اگر فایل از این سقف کوچک‌تر است، upload_max_filesize و post_max_size هاست را در MultiPHP INI Editor بررسی کنید.';
    }
}
