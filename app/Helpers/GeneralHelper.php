<?php

namespace App\Helpers;

class GeneralHelper
{
    /**
     * تبدیل اعداد فارسی/عربی به انگلیسی
     */
    public static function persianToEnglishNumbers($string): string
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $string = str_replace($persian, $english, $string);

        return str_replace($arabic, $english, $string);
    }

    /**
     * تبدیل اعداد انگلیسی به فارسی
     */
    public static function englishToPersianNumbers($string): string
    {
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

        return str_replace($english, $persian, $string);
    }

    /**
     * حذف کاراکترهای غیر عددی
     */
    public static function onlyNumbers($string): string
    {
        return preg_replace('/[^0-9]/', '', $string);
    }

    /**
     * فرمت کردن اعداد با جداکننده هزارگان فارسی
     */
    public static function formatPersianNumber($number, $decimal = 0): string
    {
        $formatted = number_format($number, $decimal, '/', '،');

        return self::englishToPersianNumbers($formatted);
    }

    /**
     * فرمت کردن اعداد با جداکننده هزارگان انگلیسی
     */
    public static function formatEnglishNumber($number, $decimal = 0): string
    {
        return number_format($number, $decimal, '.', ',');
    }

    /**
     * ایجاد slug فارسی
     */
    public static function slugify($text, $separator = '-'): string
    {
        // تبدیل اعداد به انگلیسی
        $text = self::persianToEnglishNumbers($text);

        // حذف تگ‌های HTML
        $text = strip_tags($text);

        // جایگزینی کاراکترهای خاص
        $patterns = [
            '/[^\pL\pN\s\-_]+/u' => '', // حذف کاراکترهای غیر حرف/عدد (حفظ خط‌تیره)
            '/[\s]+/' => $separator, // جایگزینی فاصله با جداکننده
            '/_/' => $separator,
            '/-+/' => $separator,
            '/['.preg_quote($separator).']+/' => $separator,
        ];

        foreach ($patterns as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text);
        }

        $text = trim($text, $separator);
        $text = mb_strtolower($text, 'UTF-8');

        return $text;
    }

    /**
     * کوتاه کردن متن با حفظ کلمات
     */
    public static function truncate($text, $length = 100, $suffix = '...'): string
    {
        if (mb_strlen($text, 'UTF-8') <= $length) {
            return $text;
        }

        $text = mb_substr($text, 0, $length, 'UTF-8');
        $lastSpace = mb_strrpos($text, ' ', 0, 'UTF-8');

        if ($lastSpace !== false) {
            $text = mb_substr($text, 0, $lastSpace, 'UTF-8');
        }

        return $text.$suffix;
    }

    /**
     * تولید کد تصادفی
     */
    public static function generateRandomCode($length = 6, $type = 'numeric'): string
    {
        if ($type === 'numeric') {
            $characters = '0123456789';
        } elseif ($type === 'alphanumeric') {
            $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        } else {
            $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        }

        $code = '';
        $max = strlen($characters) - 1;

        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[random_int(0, $max)];
        }

        return $code;
    }

    /**
     * تبدیل فایل سایز به فرمت خوانا
     */
    public static function formatFileSize($bytes, $decimals = 2): string
    {
        $size = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $factor = floor((strlen($bytes) - 1) / 3);

        return sprintf("%.{$decimals}f", $bytes / pow(1024, $factor)).' '.@$size[$factor];
    }

    /**
     * بررسی وجود مقدار در آرایه چندبعدی
     */
    public static function inArrayRecursive($needle, $haystack, $strict = false): bool
    {
        foreach ($haystack as $item) {
            if (($strict ? $item === $needle : $item == $needle) ||
                (is_array($item) && self::inArrayRecursive($needle, $item, $strict))) {
                return true;
            }
        }

        return false;
    }

    /**
     * حذف کاراکترهای خاص از متن
     */
    public static function sanitizeString($string): string
    {
        $string = self::persianToEnglishNumbers($string);
        $string = preg_replace('/[^\p{L}\p{N}\s\-_.,;:!?@]/u', '', $string);

        return trim($string);
    }
}
