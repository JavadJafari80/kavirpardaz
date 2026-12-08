<?php

namespace Packages\Store\Database\Seeders\Concerns;

trait LoadsHardwareCatalog
{
    /**
     * @return array{categories: list<array<string, mixed>>, products: list<array<string, mixed>>, source?: string}
     */
    protected function hardwareCatalog(): array
    {
        $path = dirname(__DIR__).'/data/hardware/catalog.json';
        if (! is_file($path)) {
            throw new \RuntimeException('Hardware catalog missing: '.$path);
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data) || empty($data['products']) || empty($data['categories'])) {
            throw new \RuntimeException('Hardware catalog JSON is invalid.');
        }

        return $data;
    }

    protected function hardwareDataPath(string $relative = ''): string
    {
        $base = dirname(__DIR__).'/data/hardware';

        return $relative === '' ? $base : $base.DIRECTORY_SEPARATOR.ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative), DIRECTORY_SEPARATOR);
    }
}
