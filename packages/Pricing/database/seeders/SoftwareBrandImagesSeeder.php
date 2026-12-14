<?php

namespace Packages\Pricing\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductImage;
use Packages\Catalog\Services\SoftwareHubService;

/**
 * Attaches Sepidar / Rahkaran campaign banners as product heroes.
 */
class SoftwareBrandImagesSeeder extends Seeder
{
    private const PUBLIC_DIR = 'img/products/banners';

    /** @var array<string, array{hero: string, gallery?: list<string>}> */
    private const MAP = [
        'sepidar-erp-system-demo' => [
            'hero' => 'sepidar-accounting-banner.jpg',
            'gallery' => ['sepidar-accounting-mobile.jpg'],
        ],
        'sepidar-cloud' => [
            'hero' => 'sepidar-cloud-banner.jpg',
            'gallery' => ['sepidar-cloud-mobile.jpg'],
        ],
        'rahkaran-cloud' => [
            'hero' => 'rahkaran-cloud-banner.jpg',
            'gallery' => ['rahkaran-cloud-mobile.jpg'],
        ],
    ];

    public function run(): void
    {
        $this->mirrorCampaignFiles();

        foreach (self::MAP as $slug => $config) {
            $product = Product::query()->where('slug', $slug)->first();
            if (! $product) {
                $this->command?->warn("Brand product missing: {$slug}");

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

            foreach ($config['gallery'] ?? [] as $file) {
                $rel = self::PUBLIC_DIR.'/'.$file;
                if (! is_file(public_path($rel))) {
                    continue;
                }
                $this->upsertImage($product, $rel, $product->name, $sort++, primary: false);
            }
        }

        app(SoftwareHubService::class)->forgetCache();
        $this->command?->info('Software brand banners synced.');
    }

    private function mirrorCampaignFiles(): void
    {
        $sourceDir = __DIR__.'/data/software/banners';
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
