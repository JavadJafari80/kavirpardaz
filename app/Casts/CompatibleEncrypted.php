<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Encrypts values at rest while remaining readable for legacy plaintext rows.
 * Re-encrypting an already-encrypted payload is a no-op.
 */
class CompatibleEncrypted implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $raw = (string) $value;

        try {
            return Crypt::decryptString($raw);
        } catch (Throwable) {
            return $raw;
        }
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $plainOrCipher = (string) $value;

        if (self::isEncryptedPayload($plainOrCipher)) {
            return $plainOrCipher;
        }

        return Crypt::encryptString($plainOrCipher);
    }

    public static function isEncryptedPayload(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        try {
            Crypt::decryptString($value);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function encryptIfPlain(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (self::isEncryptedPayload($value)) {
            return $value;
        }

        return Crypt::encryptString($value);
    }

    public static function decryptCompatible(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return $value;
        }
    }
}
