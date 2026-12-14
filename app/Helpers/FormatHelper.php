<?php

namespace App\Helpers;

use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;

/**
 * قالب‌بندی فارسی پنل مدیریت: اعداد فارسی، مبلغ تومانی، تاریخ شمسی و ماه‌های جلالی
 */
class FormatHelper
{
    private const FA_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    /**
     * تبدیل ارقام لاتین به فارسی
     */
    public static function faNum(int|string|null $value): string
    {
        return strtr((string) $value, array_combine(range(0, 9), self::FA_DIGITS));
    }

    /**
     * عدد با جداکننده هزارگان و ارقام فارسی
     */
    public static function faNumber(int|float|string|null $value, int $decimals = 0): string
    {
        return self::faNum(number_format((float) $value, $decimals, '.', '،'));
    }

    /**
     * مبلغ تومانی کامل (مثلاً ۱۸۴٬۳۰۰٬۰۰۰ تومان)
     */
    public static function faMoney(int|float|string|null $amount, bool $withUnit = true): string
    {
        $formatted = self::faNumber($amount, 0);

        return $withUnit ? $formatted.' تومان' : $formatted;
    }

    /**
     * مبلغ فشرده بر حسب میلیون تومان (مطابق طرح مرجع: ۴۸۶٫۲ م.ت)
     */
    public static function faMoneyCompact(int|float|string|null $amount, bool $withUnit = true): string
    {
        $millions = ((float) $amount) / 1_000_000;

        if ($millions >= 1000) {
            $label = self::faNumber($millions / 1000, 1).' میلیارد';
        } elseif ($millions >= 1) {
            $label = self::faNum(rtrim(rtrim(number_format($millions, 1, '.', ''), '0'), '.'));
        } elseif ((float) $amount > 0) {
            return self::faMoney($amount, $withUnit);
        } else {
            $label = self::faNum(0);
        }

        return $withUnit ? $label.' م.ت' : $label;
    }

    /**
     * درصد فارسی (مثلاً ۸۲٫۴٪)
     */
    public static function faPercent(float|int|null $value, int $decimals = 1): string
    {
        return self::faNum(rtrim(rtrim(number_format((float) $value, $decimals, '.', ''), '0'), '.')).'٪';
    }

    /**
     * تاریخ شمسی کوتاه (۲۵ اردیبهشت ۱۴۰۴)
     */
    public static function faDate(string|\Carbon\CarbonInterface|null $date = null): string
    {
        if (empty($date)) {
            return '—';
        }

        $jalali = $date instanceof \Carbon\CarbonInterface
            ? Jalalian::fromCarbon($date)
            : Jalalian::forge($date);

        return self::faNum($jalali->format('d')).' '.$jalali->format('%B').' '.self::faNum($jalali->format('Y'));
    }

    /**
     * تاریخ شمسی عددی (۱۴۰۴/۰۹/۲۲)
     */
    public static function faDateNum(string|\Carbon\CarbonInterface|null $date = null): string
    {
        $jalali = self::jalaliOrNull($date);

        return $jalali ? self::faNum($jalali->format('Y/m/d')) : '—';
    }

    /**
     * تاریخ و ساعت شمسی عددی (۱۴۰۴/۰۹/۲۲ ۱۴:۳۰)
     */
    public static function faDateTimeNum(string|\Carbon\CarbonInterface|null $date = null): string
    {
        $jalali = self::jalaliOrNull($date);

        return $jalali ? self::faNum($jalali->format('Y/m/d H:i')) : '—';
    }

    private static function jalaliOrNull(string|\Carbon\CarbonInterface|null $date): ?Jalalian
    {
        if ($date === null || $date === '') {
            return null;
        }

        try {
            $carbon = $date instanceof \Carbon\CarbonInterface ? $date : \Carbon\Carbon::parse($date);

            return Jalalian::fromCarbon($carbon);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * تاریخ و ساعت شمسی (۲۵ اردیبهشت ۱۴۰۴ ساعت ۱۴:۳۰)
     */
    public static function faDateTime(string|\Carbon\CarbonInterface|null $date = null): string
    {
        if (empty($date)) {
            return '—';
        }

        $carbon = $date instanceof \Carbon\CarbonInterface ? $date : \Carbon\Carbon::parse($date);
        $jalali = Jalalian::fromCarbon($carbon);

        return self::faNum($jalali->format('d')).' '.$jalali->format('%B')
            .' '.self::faNum($jalali->format('Y')).' ساعت '.self::faNum($jalali->format('H:i'));
    }

    /**
     * تاریخ شمسی کامل با روز هفته (سه‌شنبه، ۲۵ اردیبهشت ۱۴۰۴)
     */
    public static function faDateLong(string|\Carbon\CarbonInterface|null $date = null): string
    {
        if (empty($date)) {
            return '—';
        }

        $jalali = $date instanceof \Carbon\CarbonInterface
            ? Jalalian::fromCarbon($date)
            : Jalalian::forge($date);

        return $jalali->format('%A').'، '.self::faNum($jalali->format('d')).' '.$jalali->format('%B').' '.self::faNum($jalali->format('Y'));
    }

    /**
     * برچسب فارسی ماه جلالی (مثلاً «اردیبهشت ۱۴۰۴» یا فقط «اردیبهشت»)
     */
    public static function jalaliMonthLabel(int $year, int $month, bool $withYear = false): string
    {
        [$gy, $gm, $gd] = CalendarUtils::toGregorian($year, $month, 1);
        $monthName = Jalalian::fromCarbon(\Carbon\Carbon::create($gy, $gm, $gd, 0, 0, 0))->format('%B');

        return $withYear ? $monthName.' '.self::faNum($year) : $monthName;
    }

    /**
     * ابتدای ماه جلالی جاری به میلادی
     */
    public static function jalaliMonthStart(string|\Carbon\CarbonInterface|null $date = null): \Carbon\Carbon
    {
        $jalali = $date instanceof \Carbon\CarbonInterface
            ? Jalalian::fromCarbon($date)
            : Jalalian::forge($date ?? now());

        [$gy, $gm, $gd] = CalendarUtils::toGregorian($jalali->getYear(), $jalali->getMonth(), 1);

        return \Carbon\Carbon::create($gy, $gm, $gd, 0, 0, 0);
    }

    /**
     * پایان ماه جلالی جاری به میلادی
     */
    public static function jalaliMonthEnd(string|\Carbon\CarbonInterface|null $date = null): \Carbon\Carbon
    {
        $jalali = $date instanceof \Carbon\CarbonInterface
            ? Jalalian::fromCarbon($date)
            : Jalalian::forge($date ?? now());

        $lastDay = CalendarUtils::jalaliMonthLength($jalali->getYear(), $jalali->getMonth());

        [$gy, $gm, $gd] = CalendarUtils::toGregorian($jalali->getYear(), $jalali->getMonth(), $lastDay);

        return \Carbon\Carbon::create($gy, $gm, $gd, 23, 59, 59);
    }

    /**
     * ابتدای ماه جلالی N ماه قبل به میلادی
     */
    public static function jalaliMonthStartBack(int $monthsBack, string|\Carbon\CarbonInterface|null $date = null): \Carbon\Carbon
    {
        $jalali = $date instanceof \Carbon\CarbonInterface
            ? Jalalian::fromCarbon($date)
            : Jalalian::forge($date ?? now());

        $month = $jalali->getMonth() - $monthsBack;
        $year = $jalali->getYear();

        while ($month < 1) {
            $month += 12;
            $year--;
        }

        [$gy, $gm, $gd] = CalendarUtils::toGregorian($year, $month, 1);

        return \Carbon\Carbon::create($gy, $gm, $gd, 0, 0, 0);
    }

    /**
     * گام‌های ماهانه جلالی برای نمودار روند (قدیمی‌ترین → جدیدترین)
     *
     * @return array<int, array{start: \Carbon\Carbon, end: \Carbon\Carbon, label: string, year: int, month: int}>
     */
    public static function jalaliMonthSteps(int $count = 6, string|\Carbon\CarbonInterface|null $date = null): array
    {
        $now = $date instanceof \Carbon\CarbonInterface ? $date : ($date ? \Carbon\Carbon::parse($date) : now());
        $steps = [];

        for ($i = $count - 1; $i >= 0; $i--) {
            $start = self::jalaliMonthStartBack($i, $now);
            $jalali = Jalalian::fromCarbon($start);
            $steps[] = [
                'start' => $start,
                'end' => $start->copy()->endOfMonth(),
                'label' => self::jalaliMonthLabel($jalali->getYear(), $jalali->getMonth()),
                'year' => $jalali->getYear(),
                'month' => $jalali->getMonth(),
            ];
        }

        return $steps;
    }

    /**
     * آواتار حرف اول نام (برای نمایش حرف فارسی)
     */
    public static function initialLetter(?string $name): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            return '؟';
        }

        $word = preg_split('/\s+/u', $name)[0] ?? $name;

        return mb_substr($word, 0, 1);
    }
}
