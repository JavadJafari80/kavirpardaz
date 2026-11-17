<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

class FileHelper
{
    /**
     * Get image/file URL (public or private)
     */
    public static function getImageUrl(?string $path, ?string $default = null): string
    {
        if (empty($path)) {
            return $default ?? asset('img/book/default-book.jpg');
        }

        $cleanPath = self::cleanPath($path);

        if (Storage::disk('public')->exists($cleanPath)) {
            return Storage::disk('public')->url($cleanPath);
        }

        if (Storage::disk('private')->exists($cleanPath)) {

            // Route-based secure access (BEST for local)
            if (Route::has('private.file')) {
                return route('private.file', ['path' => $cleanPath]);
            }
        }

        return $default ?? asset('img/book/default-book.jpg');
    }

    /**
     * Clean storage path
     */
    public static function cleanPath(string $path): string
    {
        $path = ltrim($path, '/');

        $prefixes = [
            'storage/',
            'app/public/',
            'app/private/',
            'public/',
            'private/',
        ];

        foreach ($prefixes as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return substr($path, strlen($prefix));
            }
        }

        return $path;
    }

    /**
     * Check file exists in any disk
     */
    public static function fileExists(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        $cleanPath = self::cleanPath($path);

        return
            Storage::disk('public')->exists($cleanPath) ||
            Storage::disk('private')->exists($cleanPath);
    }

    /**
     * Get private file URL (route-based, safe for local)
     */
    public static function getPrivateFileUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        $cleanPath = self::cleanPath($path);

        if (! Storage::disk('private')->exists($cleanPath)) {
            return null;
        }

        if (Route::has('private.file')) {
            return route('private.file', ['path' => $cleanPath]);
        }

        return null;
    }
}
