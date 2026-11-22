<?php

namespace App\Support\SoftwareDocuments;

final class SoftwareDocumentType
{
    public const PROFORMA = 'proforma';

    public const INVOICE = 'invoice';

    public static function labels(): array
    {
        return [
            self::PROFORMA => 'پیش‌فاکتور',
            self::INVOICE => 'فاکتور',
        ];
    }

    public static function isValid(string $type): bool
    {
        return in_array($type, [self::PROFORMA, self::INVOICE], true);
    }
}
