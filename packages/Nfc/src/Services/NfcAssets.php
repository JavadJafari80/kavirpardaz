<?php

namespace Packages\Nfc\Services;

class NfcAssets
{
    public static function cssPath(): string
    {
        $package = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.'nfc-card.css';
        if (is_file($package)) {
            return $package;
        }

        return public_path('css/nfc-card.css');
    }

    public static function cssUrl(): string
    {
        $path = self::cssPath();
        $version = is_file($path) ? (string) filemtime($path) : (string) time();

        return url('/nfc/assets/nfc-card.css').'?v='.$version;
    }

    public static function cssContents(): string
    {
        $path = self::cssPath();

        return is_file($path) ? (string) file_get_contents($path) : '';
    }
}
