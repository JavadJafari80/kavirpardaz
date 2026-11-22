<?php

namespace App\Services\Hardware;

use App\Models\User;
use App\Services\AdminAccessService;

class HardwareAccessService
{
    public function assertCanAccess(User $user, string $path): void
    {
        abort_unless(
            $user->isAdmin() && AdminAccessService::userCanAccessPath($user, trim($path, '/')),
            403,
            'شما به این بخش دسترسی ندارید.'
        );
    }

    public function can(User $user, string $path): bool
    {
        return $user->isAdmin() && AdminAccessService::userCanAccessPath($user, trim($path, '/'));
    }
}
