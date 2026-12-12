<?php

namespace App\Support;

use Packages\Catalog\Models\Product;

/**
 * Vertical campaign art used ONLY on the mobile home product cards.
 * Desktop / hub / calculator pages keep the landscape hero_image banners.
 */
class SoftwareMobileHomeBanner
{
    /**
     * @return array<string, string> slug => public-relative path
     */
    public static function map(): array
    {
        return [
            'sepidar-erp-system-demo' => 'img/products/banners/sepidar-accounting-mobile.jpg',
            'sepidar-cloud' => 'img/products/banners/sepidar-cloud-mobile.jpg',
            'rahkaran-cloud' => 'img/products/banners/rahkaran-cloud-mobile.jpg',
            'dasht-omoomi' => 'img/products/dasht/omoomi-mobile.jpg',
            'dasht-pooshak-kaif-kafsh' => 'img/products/dasht/pooshak-mobile.jpg',
            'dasht-arayeshi-behdashti' => 'img/products/dasht/arayeshi-mobile.jpg',
            'dasht-supermarket' => 'img/products/dasht/supermarket-mobile.jpg',
            'dasht-lovazem-yadaki' => 'img/products/dasht/yadaki-mobile.jpg',
            'dasht-abzar-yeragh' => 'img/products/dasht/abzar-mobile.jpg',
            'dasht-ghanadi-ajil' => 'img/products/dasht/ghanadi-mobile.jpg',
            'dasht-computer-mobile' => 'img/products/dasht/computer-mobile.jpg',
            'dasht-lovazem-khanegi' => 'img/products/dasht/khanegi-mobile.jpg',
            'dasht-lovazem-tahrir' => 'img/products/dasht/tahrir-mobile.jpg',
        ];
    }

    public static function relativePathForSlug(string $slug): ?string
    {
        return self::map()[$slug] ?? null;
    }

    public static function urlFor(?Product $product, ?string $fallback = null): ?string
    {
        if (! $product) {
            return $fallback;
        }

        $relative = self::relativePathForSlug($product->slug);
        if ($relative && is_file(public_path($relative))) {
            return asset($relative);
        }

        return $product->heroImageUrl($fallback);
    }

    public static function hasMobileArt(?Product $product): bool
    {
        if (! $product) {
            return false;
        }

        $relative = self::relativePathForSlug($product->slug);

        return $relative !== null && is_file(public_path($relative));
    }
}
