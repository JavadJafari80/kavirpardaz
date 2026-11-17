<?php

namespace App\Services;

use App\Models\AdminSubsection;
use App\Models\User;

class AdminAccessService
{
    /** @var array<string, string> */
    private const PATH_ALIASES = [
        'admin/setting' => 'admin/settings',
        'admin/settings' => 'admin/settings',
    ];

    public static function roleIdsFor(User $user): array
    {
        return $user->roles()->pluck('roles.id')->toArray();
    }

    public static function accessibleSubsections(User $user)
    {
        $roleIds = self::roleIdsFor($user);

        if (empty($roleIds)) {
            return collect();
        }

        return AdminSubsection::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('roles.id', $roleIds))
            ->get();
    }

    public static function userCanAccessPath(User $user, string $path): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        $roleIds = self::roleIdsFor($user);

        if (empty($roleIds)) {
            return false;
        }

        $currentPath = self::normalizePath(trim($path, '/'));

        $links = AdminSubsection::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('roles.id', $roleIds))
            ->pluck('link')
            ->filter()
            ->map(fn ($link) => self::normalizePath(trim($link, '/')))
            ->unique()
            ->sortByDesc(fn ($link) => strlen($link));

        foreach ($links as $link) {
            if ($link === '') {
                continue;
            }

            if ($currentPath === $link) {
                return true;
            }

            if (str_starts_with($currentPath, $link.'/')) {
                return true;
            }
        }

        return false;
    }

    public static function normalizePath(string $path): string
    {
        return self::PATH_ALIASES[$path] ?? $path;
    }
}
