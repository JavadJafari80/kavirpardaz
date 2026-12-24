<?php

namespace Packages\Nfc\Services;

class NfcAmountWords
{
    public static function toman(int $amount): string
    {
        if ($amount <= 0) {
            return 'صفر تومان';
        }

        return self::number($amount).' تومان';
    }

    public static function number(int $number): string
    {
        if ($number === 0) {
            return 'صفر';
        }

        $parts = [];
        $scales = [
            1000000000 => 'میلیارد',
            1000000 => 'میلیون',
            1000 => 'هزار',
        ];

        foreach ($scales as $value => $label) {
            if ($number >= $value) {
                $parts[] = self::underThousand(intdiv($number, $value)).' '.$label;
                $number %= $value;
            }
        }

        if ($number > 0) {
            $parts[] = self::underThousand($number);
        }

        return implode(' و ', $parts);
    }

    private static function underThousand(int $number): string
    {
        $ones = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه'];
        $teens = ['ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده'];
        $tens = ['', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود'];
        $hundreds = ['', 'یکصد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد'];

        $chunks = [];
        $hundred = intdiv($number, 100);
        $rest = $number % 100;

        if ($hundred > 0) {
            $chunks[] = $hundreds[$hundred];
        }

        if ($rest >= 10 && $rest < 20) {
            $chunks[] = $teens[$rest - 10];
        } else {
            $ten = intdiv($rest, 10);
            $one = $rest % 10;
            if ($ten > 0) {
                $chunks[] = $tens[$ten];
            }
            if ($one > 0) {
                $chunks[] = $ones[$one];
            }
        }

        return implode(' و ', $chunks);
    }
}
