<?php

namespace App\Helpers;

use Carbon\Carbon;
use Morilog\Jalali\Jalalian;

class PersianDateHelper
{
    /**
     * تبدیل تاریخ شمسی به میلادی (با پشتیبانی از تاریخ و ساعت)
     */
    public static function jalaliToGregorian($jalaliDate, $outputFormat = 'Y-m-d H:i:s'): ?string
    {
        if (empty($jalaliDate)) {
            return null;
        }

        try {
            // تبدیل اعداد فارسی/عربی به انگلیسی
            $jalaliDate = GeneralHelper::persianToEnglishNumbers($jalaliDate);
            $jalaliDate = trim($jalaliDate);

            // جدا کردن تاریخ و زمان
            $parts = explode(' ', $jalaliDate);
            $datePart = $parts[0];
            $timePart = isset($parts[1]) ? $parts[1] : '00:00:00';

            // تکمیل فرمت زمان اگر لازم باشد
            if ($timePart !== '00:00:00') {
                if (substr_count($timePart, ':') === 1) {
                    $timePart .= ':00';
                }
            }

            // تشخیص فرمت تاریخ
            $dateFormat = strpos($datePart, '/') !== false ? 'Y/m/d' : 'Y-m-d';

            // تبدیل تاریخ
            $jalalian = Jalalian::fromFormat($dateFormat, $datePart);
            $carbon = $jalalian->toCarbon();

            // اضافه کردن زمان
            if ($timePart !== '00:00:00') {
                [$hour, $minute, $second] = explode(':', $timePart);
                $carbon->setTime($hour, $minute, $second);
            }

            return $carbon->format($outputFormat);

        } catch (\Throwable $e) {
            \Log::error('Jalali to Gregorian conversion error', [
                'input' => $jalaliDate,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * تبدیل تاریخ میلادی به شمسی
     */
    public static function gregorianToJalali($gregorianDate = null, $outputFormat = 'Y/m/d H:i:s', $withPersianNumbers = true): string
    {
        try {
            if (empty($gregorianDate)) {
                $carbon = Carbon::now();
            } elseif ($gregorianDate instanceof Carbon) {
                $carbon = $gregorianDate;
            } else {
                $carbon = Carbon::parse($gregorianDate);
            }

            $jalalian = Jalalian::fromCarbon($carbon);
            $result = $jalalian->format($outputFormat);

            return $withPersianNumbers ? GeneralHelper::englishToPersianNumbers($result) : $result;

        } catch (\Throwable $e) {
            \Log::error('Gregorian to Jalali conversion error', [
                'input' => $gregorianDate,
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    public static function dbToJalali($dbDate): string
    {
        if (empty($dbDate) || $dbDate === null) {
            return '';
        }
        $carbon = Carbon::parse($dbDate);

        $jalalian = Jalalian::fromCarbon($carbon);

        $result = $jalalian->format('Y/m/d H:i');

        return $result;
    }

    /**
     * تاریخ و زمان فعلی به شمسی
     */
    public static function nowJalali($format = 'Y/m/d H:i:s', $withPersianNumbers = true): string
    {
        $jalalian = Jalalian::now();
        $result = $jalalian->format($format);

        return $withPersianNumbers ? GeneralHelper::englishToPersianNumbers($result) : $result;
    }

    /**
     * تاریخ فعلی به شمسی (بدون ساعت)
     */
    public static function todayJalali($format = 'Y/m/d', $withPersianNumbers = true): string
    {
        return self::nowJalali($format, $withPersianNumbers);
    }

    /**
     * بررسی معتبر بودن تاریخ شمسی
     */
    public static function isValidJalaliDate($date, $hasTime = false): bool
    {
        if (empty($date)) {
            return false;
        }

        try {
            $date = GeneralHelper::persianToEnglishNumbers($date);
            $format = $hasTime ? 'Y/m/d H:i:s' : 'Y/m/d';
            Jalalian::fromFormat($format, $date);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * تبدیل تاریخ شمسی به میلادی
     */
    public static function toGregorian($jalaliDate, string $format = 'Y-m-d'): ?string
    {
        if (empty($jalaliDate)) {
            return null;
        }

        try {
            return Jalalian::fromFormat('Y/m/d', $jalaliDate)
                ->toCarbon()
                ->format($format);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * تاریخ امروز شمسی
     */
    public static function today(string $format = 'Y/m/d'): string
    {
        return Jalalian::now()->format($format);
    }

    /**
     * اعتبارسنجی واقعی تاریخ شمسی
     */
    public static function validateJalaliDate($jalaliDate): bool
    {
        if (empty($jalaliDate)) {
            return false;
        }

        try {
            Jalalian::fromFormat('Y/m/d', $jalaliDate);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * افزودن روز / ماه / سال به تاریخ شمسی
     */
    public static function addToJalali(
        string $jalaliDate,
        int $days = 0,
        int $months = 0,
        int $years = 0
    ): string {
        try {
            $date = Jalalian::fromFormat('Y/m/d', $jalaliDate);

            if ($years !== 0) {
                $date = $date->addYears($years);
            }

            if ($months !== 0) {
                $date = $date->addMonths($months);
            }

            if ($days !== 0) {
                $date = $date->addDays($days);
            }

            return $date->format('Y/m/d');
        } catch (\Throwable $e) {
            return $jalaliDate;
        }
    }

    /**
     * اختلاف دو تاریخ شمسی به روز
     */
    public static function diffInDays(
        string $startJalali,
        string $endJalali
    ): ?int {
        try {
            $start = Jalalian::fromFormat('Y/m/d', $startJalali)->toCarbon();
            $end = Jalalian::fromFormat('Y/m/d', $endJalali)->toCarbon();

            return $start->diffInDays($end);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * تبدیل تاریخ شمسی به Carbon (برای ذخیره در DB)
     */
    public static function jalaliToCarbon(string $jalaliDate): ?Carbon
    {
        try {
            return Jalalian::fromFormat('Y/m/d', $jalaliDate)->toCarbon();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * تبدیل Carbon به شمسی
     */
    public static function carbonToJalali(Carbon $date, string $format = 'Y/m/d'): string
    {
        return Jalalian::fromCarbon($date)->format($format);
    }
}
