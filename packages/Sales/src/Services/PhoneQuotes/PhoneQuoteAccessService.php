<?php

namespace Packages\Sales\Services\PhoneQuotes;

use App\Models\User;
use App\Services\AdminAccessService;

class PhoneQuoteAccessService
{
    public const PATH_BASE = 'admin/phone-quotes';

    public const PATH_CREATE = 'admin/phone-quotes/create';

    public const PATH_DISCOUNT = 'admin/phone-quotes/discount';

    public static function canManage(User $user): bool
    {
        return AdminAccessService::userCanAccessPath($user, self::PATH_BASE);
    }

    public static function canCreate(User $user): bool
    {
        return AdminAccessService::userCanAccessPath($user, self::PATH_CREATE)
            || self::canManage($user);
    }

    public static function canApplyDiscount(User $user): bool
    {
        return AdminAccessService::userCanAccessPath($user, self::PATH_DISCOUNT);
    }
}
