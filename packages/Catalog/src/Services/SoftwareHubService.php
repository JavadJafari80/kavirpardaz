<?php

namespace Packages\Catalog\Services;

use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class SoftwareHubService
{
    /**
     * Softwares that belong on the public selection hub.
     * Includes main/software/system/bundle offerings that are published and actionable.
     */
    public function hubProducts(): Collection
    {
        return Cache::remember('software_hub.products.v1', 300, function () {
            return Product::query()
                ->published()
                ->whereIn('type', [
                    Product::TYPE_MAIN,
                    Product::TYPE_SOFTWARE,
                    Product::TYPE_SYSTEM,
                    Product::TYPE_BUNDLE,
                ])
                ->where(function ($query) {
                    $query->where('calculator_type', Product::CALCULATOR_INQUIRY)
                        ->orWhere('calculator_type', Product::CALCULATOR_FIXED)
                        ->orWhere('price_type', Product::PRICE_INQUIRY)
                        ->orWhereIn('slug', array_keys(Product::LANDING_ROUTES))
                        ->orWhereHas('activePricingPlan');
                })
                ->with([
                    'category:id,name,slug',
                    'images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id'),
                    'activePricingPlan:id,product_id,name,slug,is_active,is_featured,sort_order',
                ])
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        });
    }

    public function hubCategories(Collection $products): Collection
    {
        return $products
            ->pluck('category')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    /**
     * @return array{
     *   mode: string,
     *   tone: string,
     *   logo: ?string,
     *   badge: string,
     *   primary: array{label: string, url: string},
     *   secondary: ?array{label: string, url: string}
     * }
     */
    public function resolveCard(Product $product): array
    {
        $mode = $this->resolveMode($product);

        return [
            'mode' => $mode,
            'tone' => $this->resolveTone($product),
            'logo' => $this->resolveLogo($product),
            'badge' => $this->resolveBadge($product, $mode),
            'primary' => $this->resolvePrimaryCta($product, $mode),
            'secondary' => $this->resolveSecondaryCta($product, $mode),
        ];
    }

    public function resolveMode(Product $product): string
    {
        if ($product->isFixedPrice()) {
            return 'fixed';
        }

        if (isset(Product::LANDING_ROUTES[$product->slug]) || $product->isInquiryOnly()) {
            return 'inquiry';
        }

        if ($product->activePricingPlan) {
            return 'calculator';
        }

        return 'fallback';
    }

    public function resolvePrimaryCta(Product $product, ?string $mode = null): array
    {
        $mode ??= $this->resolveMode($product);

        if ($mode === 'inquiry') {
            return [
                'label' => 'مشاهده معرفی',
                'url' => $product->publicUrl(),
            ];
        }

        if ($mode === 'fixed') {
            return [
                'label' => 'خرید',
                'url' => route('products.show', ['slug' => $product->slug]),
            ];
        }

        if ($mode === 'calculator') {
            return [
                'label' => 'محاسبه قیمت',
                'url' => route('products.price', ['slug' => $product->slug]),
            ];
        }

        return [
            'label' => 'مشاهده محصول',
            'url' => $product->publicUrl(),
        ];
    }

    public function resolveSecondaryCta(Product $product, ?string $mode = null): ?array
    {
        $mode ??= $this->resolveMode($product);

        if ($mode === 'inquiry') {
            $landing = Product::LANDING_ROUTES[$product->slug] ?? null;
            $url = $landing
                ? $product->publicUrl().'#rahkaran-inquire'
                : route('consultation.booking');

            return [
                'label' => $product->cta_label ?: 'درخواست مشاوره',
                'url' => $url,
            ];
        }

        if ($mode === 'fixed' || $mode === 'calculator') {
            return [
                'label' => 'درخواست مشاوره',
                'url' => route('consultation.booking'),
            ];
        }

        return null;
    }

    public function resolveTone(Product $product): string
    {
        if (str_contains($product->slug, 'rahkaran')) {
            return 'rahkaran';
        }

        return match ($product->calculator_type) {
            Product::CALCULATOR_DASHT => 'dasht',
            Product::CALCULATOR_CLOUD => 'cloud',
            Product::CALCULATOR_MODULE => 'sepidar',
            Product::CALCULATOR_INQUIRY => str_contains($product->slug, 'rahkaran') ? 'rahkaran' : 'neutral',
            default => match (true) {
                str_contains($product->slug, 'dasht') => 'dasht',
                str_contains($product->slug, 'sepidar-cloud') => 'cloud',
                str_contains($product->slug, 'sepidar') => 'sepidar',
                default => 'neutral',
            },
        };
    }

    public function resolveLogo(Product $product): ?string
    {
        // Prefer campaign hero/gallery photos over fixed brand marks.
        if ($product->hero_image || $product->images->isNotEmpty()) {
            return null;
        }

        if (str_contains($product->slug, 'rahkaran')) {
            return 'img/products/rahkaran-mark.png';
        }

        if (str_contains($product->slug, 'dasht')) {
            return 'img/products/dasht-mark.png';
        }

        if (str_contains($product->slug, 'sepidar')) {
            return 'img/products/sepidar.png';
        }

        return null;
    }

    public function resolveBadge(Product $product, ?string $mode = null): string
    {
        $mode ??= $this->resolveMode($product);

        if ($mode === 'inquiry') {
            return 'مسیر مشاوره تخصصی';
        }

        if ($mode === 'fixed') {
            return 'قیمت ثابت';
        }

        return match ($product->calculator_type) {
            Product::CALCULATOR_DASHT => 'نسخه فروشگاهی',
            Product::CALCULATOR_CLOUD => 'اشتراک ابری',
            Product::CALCULATOR_MODULE => 'ماشین‌حساب ماژولی',
            default => $product->category?->name ?: 'نرم‌افزار',
        };
    }

    public function imageUrl(Product $product): ?string
    {
        if ($hero = $product->heroImageUrl()) {
            return $hero;
        }

        $image = $product->images->first();
        if ($image && method_exists($image, 'getUrl')) {
            return $image->getUrl();
        }

        if ($image && ! empty($image->path)) {
            return asset('storage/'.$image->path);
        }

        return null;
    }

    public function forgetCache(): void
    {
        Cache::forget('software_hub.products.v1');
    }
}
