<?php

namespace Packages\Pricing\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductImage;
use Packages\Catalog\Services\SoftwareHubService;

/**
 * Attaches Dasht campaign creatives to each guild product as hero + gallery.
 *
 * Source files live in seeders/data/dasht/campaign and are mirrored to
 * public/img/products/dasht so they ship with the repo (no storage:link needed).
 */
class DashtProductImagesSeeder extends Seeder
{
    private const PUBLIC_DIR = 'img/products/dasht';

    /** @var array<string, array{hero: string, gallery: list<string>}> */
    private const MAP = [
        'dasht-omoomi' => [
            'hero' => 'omoomi-banner.jpg',
            'gallery' => [
                'omoomi-mobile.jpg',
                'omoomi-intro.jpg',
                'versions-overview.jpg',
                'features.jpg',
                'omoomi-support.jpg',
                'omoomi-support-detail.jpg',
                'brand-logo.jpg',
            ],
        ],
        'dasht-pooshak-kaif-kafsh' => [
            'hero' => 'pooshak-banner.jpg',
            'gallery' => [
                'pooshak-mobile.jpg',
                'pooshak-slogan.jpg',
                'pooshak-why.jpg',
                'pooshak-rack.jpg',
                'pooshak-shelves.jpg',
                'pooshak-window.jpg',
                'pooshak-rack-2.jpg',
                'pooshak-rack-url.jpg',
                'pooshak-shelves-2.jpg',
                'pooshak-shelves-url.jpg',
                'pooshak-window-2.jpg',
                'pooshak-window-url.jpg',
            ],
        ],
        'dasht-arayeshi-behdashti' => [
            'hero' => 'arayeshi-banner.jpg',
            'gallery' => ['arayeshi-mobile.jpg', 'features.jpg', 'versions-overview.jpg', 'omoomi-intro.jpg'],
        ],
        'dasht-supermarket' => [
            'hero' => 'supermarket-banner.jpg',
            'gallery' => ['supermarket-mobile.jpg', 'features.jpg', 'versions-overview.jpg', 'omoomi-intro.jpg'],
        ],
        'dasht-lovazem-yadaki' => [
            'hero' => 'yadaki-banner.jpg',
            'gallery' => ['yadaki-mobile.jpg', 'yadaki-slogan.jpg', 'yadaki-poster.jpg', 'features.jpg'],
        ],
        'dasht-abzar-yeragh' => [
            'hero' => 'abzar-banner.jpg',
            'gallery' => ['abzar-mobile.jpg', 'versions-overview.jpg', 'features.jpg'],
        ],
        'dasht-ghanadi-ajil' => [
            'hero' => 'ghanadi-banner.jpg',
            'gallery' => ['ghanadi-mobile.jpg', 'ghanadi-poster.jpg', 'features.jpg', 'versions-overview.jpg'],
        ],
        'dasht-computer-mobile' => [
            'hero' => 'computer-banner.jpg',
            'gallery' => ['computer-mobile.jpg', 'features.jpg', 'versions-overview.jpg'],
        ],
        'dasht-lovazem-khanegi' => [
            'hero' => 'khanegi-banner.jpg',
            'gallery' => ['khanegi-mobile.jpg', 'khanegi-slogan.jpg', 'khanegi-poster.jpg', 'features.jpg'],
        ],
        'dasht-lovazem-tahrir' => [
            'hero' => 'tahrir-banner.jpg',
            'gallery' => ['tahrir-mobile.jpg', 'features.jpg', 'versions-overview.jpg', 'brand-logo.jpg'],
        ],
    ];

    public function run(): void
    {
        $this->mirrorCampaignFiles();

        foreach (self::MAP as $slug => $config) {
            $product = Product::query()->where('slug', $slug)->first();
            if (! $product) {
                $this->command?->warn("Dasht product missing: {$slug}");

                continue;
            }

            $heroRel = self::PUBLIC_DIR.'/'.$config['hero'];
            if (! is_file(public_path($heroRel))) {
                $this->command?->warn("Hero file missing for {$slug}: {$heroRel}");

                continue;
            }

            $product->update(['hero_image' => $heroRel]);
            $product->images()->update(['is_primary' => false]);

            $sort = 0;
            $this->upsertImage($product, $heroRel, $product->name, $sort++, primary: true);

            foreach ($config['gallery'] as $file) {
                $rel = self::PUBLIC_DIR.'/'.$file;
                if (! is_file(public_path($rel))) {
                    continue;
                }
                $this->upsertImage($product, $rel, $product->name, $sort++, primary: false);
            }
        }

        app(SoftwareHubService::class)->forgetCache();
        $this->command?->info('Dasht product images synced.');
    }

    private function mirrorCampaignFiles(): void
    {
        $sourceDir = __DIR__.'/data/dasht/campaign';
        $publicDir = public_path(self::PUBLIC_DIR);
        File::ensureDirectoryExists($publicDir);

        if (! is_dir($sourceDir)) {
            return;
        }

        foreach (File::files($sourceDir) as $file) {
            $dest = $publicDir.DIRECTORY_SEPARATOR.$file->getFilename();
            if (! is_file($dest) || filesize($dest) !== $file->getSize()) {
                File::copy($file->getPathname(), $dest);
            }
        }
    }

    private function upsertImage(Product $product, string $path, string $alt, int $sort, bool $primary): void
    {
        $existing = ProductImage::query()
            ->where('product_id', $product->id)
            ->where('path', $path)
            ->first();

        if ($existing) {
            $existing->update([
                'alt' => $alt,
                'sort_order' => $sort,
                'is_primary' => $primary,
            ]);

            return;
        }

        ProductImage::create([
            'product_id' => $product->id,
            'path' => $path,
            'alt' => $alt,
            'sort_order' => $sort,
            'is_primary' => $primary,
        ]);
    }
}
