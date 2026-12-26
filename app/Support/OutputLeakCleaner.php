<?php

namespace App\Support;

class OutputLeakCleaner
{
    /**
     * بعضی هاست‌ها قبل از پاسخ یک خط خالی یا BOM می‌فرستند.
     * XML بعد از آن دیگر معتبر نیست؛ فقط خروجیِ کاملاً سفید پاک می‌شود.
     */
    public static function discardWhitespace(): void
    {
        if (headers_sent()) {
            return;
        }

        while (ob_get_level() > 0) {
            $contents = ob_get_contents();
            if (! is_string($contents)) {
                break;
            }

            if ($contents === '') {
                break;
            }

            $normalized = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
            if (trim($normalized) !== '') {
                break;
            }

            ob_end_clean();
        }
    }
}
