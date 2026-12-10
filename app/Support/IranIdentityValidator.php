<?php

namespace App\Support;

class IranIdentityValidator
{
    public static function normalizeMobile(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';
        if (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }
        if (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '0'.$digits;
        }

        return preg_match('/^09\d{9}$/', $digits) ? $digits : null;
    }

    public static function isValidMobile(?string $value): bool
    {
        return self::normalizeMobile($value) !== null;
    }

    public static function normalizeNationalId(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

        return strlen($digits) === 10 ? $digits : null;
    }

    public static function isValidNationalId(?string $value): bool
    {
        $code = self::normalizeNationalId($value);
        if ($code === null) {
            return false;
        }

        if (preg_match('/^(\d)\1{9}$/', $code)) {
            return false;
        }

        $check = (int) $code[9];
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += ((int) $code[$i]) * (10 - $i);
        }
        $remainder = $sum % 11;

        return $remainder < 2 ? $check === $remainder : $check === (11 - $remainder);
    }

    public static function normalizeCompanyNationalId(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

        return strlen($digits) === 11 ? $digits : null;
    }

    public static function isValidCompanyNationalId(?string $value): bool
    {
        $code = self::normalizeCompanyNationalId($value);
        if ($code === null) {
            return false;
        }

        if (preg_match('/^(\d)\1{10}$/', $code)) {
            return false;
        }

        $weights = [29, 27, 23, 19, 17, 29, 27, 23, 19, 17];
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $sum += ((int) $code[$i]) * $weights[$i];
        }

        $remainder = $sum % 11;
        $control = $remainder === 10 ? 0 : $remainder;

        return ((int) $code[10]) === $control;
    }

    public static function normalizePostalCode(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

        return strlen($digits) === 10 ? $digits : null;
    }

    public static function isValidPostalCode(?string $value): bool
    {
        return self::normalizePostalCode($value) !== null;
    }

    public static function normalizeIban(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $iban = strtoupper(preg_replace('/\s+/', '', (string) $value) ?? '');

        return preg_match('/^IR\d{24}$/', $iban) ? $iban : null;
    }

    public static function isValidIban(?string $value): bool
    {
        $iban = self::normalizeIban($value);
        if ($iban === null) {
            return false;
        }

        $rearranged = substr($iban, 4).substr($iban, 0, 4);
        $numeric = '';
        foreach (str_split($rearranged) as $char) {
            if (ctype_alpha($char)) {
                $numeric .= (string) (ord($char) - 55);
            } else {
                $numeric .= $char;
            }
        }

        return self::mod97($numeric) === 1;
    }

    private static function mod97(string $numeric): int
    {
        $checksum = 0;
        foreach (str_split($numeric, 7) as $chunk) {
            $checksum = (int) (($checksum.$chunk) % 97);
        }

        return $checksum;
    }
}
