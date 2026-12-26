<?php

namespace App\Services\Seo;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Packages\Settings\Helpers\SettingsHelper;

class SitemapService
{
    public const SETTING_ENABLED = 'sitemap_enabled';

    private const DIR = 'sitemap';

    private const XML_FILE = 'sitemap/sitemap.xml';

    private const META_FILE = 'sitemap/meta.json';

    public function __construct(
        private readonly SitemapBuilder $builder,
    ) {}

    public function publicUrl(): string
    {
        return url('/sitemap.xml');
    }

    public function isEnabled(): bool
    {
        try {
            $value = SettingsHelper::get(self::SETTING_ENABLED, true);
        } catch (\Throwable) {
            return true;
        }

        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function setEnabled(bool $enabled): void
    {
        SettingsHelper::set(self::SETTING_ENABLED, $enabled, 'boolean');
    }

    /**
     * @return array{
     *   url_count: int,
     *   generated_at: ?string,
     *   enabled: bool,
     *   file_exists: bool,
     *   file_size: int,
     *   public_url: string,
     *   http_status: ?int,
     *   http_ok: bool
     * }
     */
    public function status(?bool $probeHttp = true): array
    {
        $meta = $this->readMeta();
        $path = $this->xmlPath();
        $exists = is_file($path);
        $enabled = $this->isEnabled();

        $httpStatus = null;
        if ($probeHttp) {
            try {
                $httpStatus = Http::timeout(5)
                    ->withHeaders(['Accept' => 'application/xml'])
                    ->get($this->publicUrl())
                    ->status();
            } catch (\Throwable) {
                $httpStatus = null;
            }
        }

        return [
            'url_count' => (int) ($meta['url_count'] ?? 0),
            'generated_at' => $meta['generated_at'] ?? null,
            'enabled' => $enabled,
            'file_exists' => $exists,
            'file_size' => $exists ? (int) filesize($path) : 0,
            'public_url' => $this->publicUrl(),
            'http_status' => $httpStatus,
            'http_ok' => $httpStatus === 200,
        ];
    }

    public function regenerate(): array
    {
        $entries = $this->builder->collect();
        $xml = $this->toXml($entries);

        $this->ensureDirectory();
        File::put($this->xmlPath(), $xml);

        $meta = [
            'url_count' => count($entries),
            'generated_at' => now()->toIso8601String(),
            'byte_size' => strlen($xml),
        ];
        File::put($this->metaPath(), json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return $meta;
    }

    public function ensureGenerated(): void
    {
        if (! is_file($this->xmlPath())) {
            $this->regenerate();
        }
    }

    public function xmlContents(): ?string
    {
        // فایل کش‌شده بعد از انتشار محتوا یا تغییر کد کهنه می‌ماند؛ هر بار از داده زنده ساخته می‌شود.
        $this->regenerate();

        if (! is_file($this->xmlPath())) {
            return null;
        }

        return File::get($this->xmlPath());
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    public function previewEntries(int $limit = 200): array
    {
        return array_slice($this->builder->collect(), 0, max(1, $limit));
    }

    /**
     * @param  list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>  $entries
     */
    public function toXml(array $entries): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($entries as $entry) {
            $loc = htmlspecialchars((string) $entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.$loc.'</loc>';
            if (! empty($entry['lastmod'])) {
                $lastmod = htmlspecialchars((string) $entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $lines[] = '    <lastmod>'.$lastmod.'</lastmod>';
            }
            if (! empty($entry['changefreq'])) {
                $lines[] = '    <changefreq>'.htmlspecialchars((string) $entry['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</changefreq>';
            }
            if (! empty($entry['priority'])) {
                $lines[] = '    <priority>'.htmlspecialchars((string) $entry['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</priority>';
            }
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }

    private function ensureDirectory(): void
    {
        $dir = storage_path('app/'.self::DIR);
        if (! is_dir($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
    }

    private function xmlPath(): string
    {
        return storage_path('app/'.self::XML_FILE);
    }

    private function metaPath(): string
    {
        return storage_path('app/'.self::META_FILE);
    }

    /**
     * @return array<string, mixed>
     */
    private function readMeta(): array
    {
        $path = $this->metaPath();
        if (! is_file($path)) {
            return [];
        }

        try {
            $decoded = json_decode((string) File::get($path), true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }
}
