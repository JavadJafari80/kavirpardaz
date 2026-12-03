<?php

namespace App\Services\Security;

/**
 * Blind-index helpers for exact identity lookups without storing searchable plaintext indexes.
 */
class SensitiveIdentity
{
    public static function normalizeDigits(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits !== '' ? $digits : null;
    }

    public static function hash(?string $value): ?string
    {
        $normalized = self::normalizeDigits($value);
        if ($normalized === null) {
            return null;
        }

        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7)) ?: $key;
        }

        return hash_hmac('sha256', $normalized, $key);
    }

    public static function mask(?string $value): ?string
    {
        $normalized = self::normalizeDigits($value);
        if ($normalized === null) {
            return null;
        }
        if (strlen($normalized) < 6) {
            return '****';
        }

        return substr($normalized, 0, 3).str_repeat('*', max(strlen($normalized) - 6, 0)).substr($normalized, -3);
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function scrubLogProperties(array $properties): array
    {
        $sensitive = [
            'national_id',
            'company_national_id',
            'economic_code',
            'iban',
            'mobile',
            'phone',
            'account_holder',
            'bank_account_holder',
        ];

        foreach ($properties as $key => $value) {
            if (in_array((string) $key, $sensitive, true)) {
                $properties[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $properties[$key] = self::scrubLogProperties($value);
            }
        }

        return $properties;
    }
}
