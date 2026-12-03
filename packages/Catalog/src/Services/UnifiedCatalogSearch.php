<?php

namespace Packages\Catalog\Services;

use App\Helpers\GeneralHelper;
use Packages\Catalog\Models\Product;
use Packages\Store\Models\StoreProduct;
use Illuminate\Support\Collection;

/**
 * Unified public catalog search across software (products) and hardware (store_products).
 */
class UnifiedCatalogSearch
{
    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $rawTerm, int $limit = 6): array
    {
        $term = $this->normalizeTerm($rawTerm);
        if (mb_strlen($term) < 2) {
            return ['items' => [], 'total' => 0];
        }

        $likes = $this->likeVariants($term);
        $limit = max(1, min(24, $limit));

        $softwareQuery = Product::query()
            ->published()
            ->with(['primaryImage', 'images' => fn ($q) => $q->orderBy('sort_order')->limit(1)])
            ->where(function ($q) use ($likes) {
                foreach ($likes as $like) {
                    $q->orWhere(function ($inner) use ($like) {
                        $inner->where('name', 'like', $like)
                            ->orWhere('slug', 'like', $like)
                            ->orWhere('sku', 'like', $like)
                            ->orWhere('short_description', 'like', $like)
                            ->orWhere('menu_title', 'like', $like);
                    });
                }
            });

        $hardwareQuery = StoreProduct::query()
            ->shopVisible()
            ->with(['primaryImage'])
            ->where(function ($q) use ($likes) {
                foreach ($likes as $like) {
                    $q->orWhere(function ($inner) use ($like) {
                        $inner->where('name', 'like', $like)
                            ->orWhere('slug', 'like', $like)
                            ->orWhere('sku', 'like', $like)
                            ->orWhere('short_description', 'like', $like);
                    });
                }
            });

        $softwareCount = (clone $softwareQuery)->count();
        $hardwareCount = (clone $hardwareQuery)->count();
        $total = $softwareCount + $hardwareCount;

        // Balanced mix: half slots for each catalog when both match.
        $softwareLimit = (int) ceil($limit / 2);
        $hardwareLimit = $limit - $softwareLimit;

        if ($softwareCount === 0) {
            $hardwareLimit = $limit;
            $softwareLimit = 0;
        } elseif ($hardwareCount === 0) {
            $softwareLimit = $limit;
            $hardwareLimit = 0;
        }

        $software = $softwareLimit > 0
            ? $softwareQuery->orderBy('sort_order')->limit($softwareLimit)->get(['id', 'name', 'slug', 'base_price', 'price_type'])
            : collect();

        $hardware = $hardwareLimit > 0
            ? $hardwareQuery->orderByDesc('id')->limit($hardwareLimit)->get([
                'id', 'name', 'slug', 'regular_price', 'sale_price', 'sale_starts_at', 'sale_ends_at',
                'stock_status', 'manage_stock', 'stock_qty', 'allow_backorder', 'publish_status', 'show_in_shop',
            ])
            : collect();

        // If one side under-filled, top up from the other.
        $items = $this->mapSoftware($software)
            ->concat($this->mapHardware($hardware))
            ->values();

        if ($items->count() < $limit) {
            $need = $limit - $items->count();
            if ($software->count() < $softwareCount && $softwareLimit < $limit) {
                $extra = (clone $softwareQuery)
                    ->whereNotIn('id', $software->pluck('id'))
                    ->orderBy('sort_order')
                    ->limit($need)
                    ->get(['id', 'name', 'slug', 'base_price', 'price_type']);
                $items = $items->concat($this->mapSoftware($extra));
                $need = $limit - $items->count();
            }
            if ($need > 0 && $hardware->count() < $hardwareCount) {
                $extra = (clone $hardwareQuery)
                    ->whereNotIn('id', $hardware->pluck('id'))
                    ->orderByDesc('id')
                    ->limit($need)
                    ->get([
                        'id', 'name', 'slug', 'regular_price', 'sale_price', 'sale_starts_at', 'sale_ends_at',
                        'stock_status', 'manage_stock', 'stock_qty', 'allow_backorder', 'publish_status', 'show_in_shop',
                    ]);
                $items = $items->concat($this->mapHardware($extra));
            }
        }

        return [
            'items' => $items->take($limit)->values()->all(),
            'total' => $total,
        ];
    }

    public function normalizeTerm(string $raw): string
    {
        $term = GeneralHelper::persianToEnglishNumbers($raw);
        $term = str_replace(
            ["\u{200C}", "\u{200E}", "\u{200F}", 'ي', 'ك', 'ة', 'ؤ', 'إ', 'أ', 'آ'],
            [' ', '', '', 'ی', 'ک', 'ه', 'و', 'ا', 'ا', 'ا'],
            $term
        );
        $term = preg_replace('/\s+/u', ' ', $term) ?? '';

        return trim($term);
    }

    /**
     * @return list<string>
     */
    private function likeVariants(string $term): array
    {
        $arabic = str_replace(['ی', 'ک'], ['ي', 'ك'], $term);

        return array_values(array_unique([
            '%'.$term.'%',
            '%'.$arabic.'%',
        ]));
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return Collection<int, array<string, mixed>>
     */
    private function mapSoftware(Collection $products): Collection
    {
        return $products->map(function (Product $product) {
            $image = $product->primaryImage->first()?->getUrl()
                ?? $product->images->first()?->getUrl();

            $price = null;
            if ($product->base_price !== null && (float) $product->base_price > 0) {
                $price = number_format((float) $product->base_price).' تومان';
                if ($product->price_type === Product::PRICE_FROM) {
                    $price = 'از '.$price;
                }
            }

            $meta = $product->isInquiryOnly() ? 'راهکاران · مشاوره' : 'نرم‌افزار';
            if ($product->isInquiryOnly()) {
                $price = 'درخواست مشاوره';
            }

            return [
                'type' => 'software',
                'label' => $product->name,
                'url' => $product->publicUrl(),
                'meta' => $meta,
                'image' => $image,
                'price' => $price,
                'stock' => null,
            ];
        });
    }

    /**
     * @param  Collection<int, StoreProduct>  $products
     * @return Collection<int, array<string, mixed>>
     */
    private function mapHardware(Collection $products): Collection
    {
        return $products->map(function (StoreProduct $product) {
            $imgPath = $product->primaryImage?->path;
            $image = $imgPath ? asset('storage/'.$imgPath) : null;
            $unit = (float) $product->effectiveUnitPrice();
            $price = $unit > 0 ? number_format($unit).' تومان' : null;

            $stock = match ($product->stock_status) {
                StoreProduct::STOCK_OUT => 'ناموجود',
                StoreProduct::STOCK_BACKORDER => 'پیش‌سفارش',
                default => 'موجود',
            };

            return [
                'type' => 'hardware',
                'label' => $product->name,
                'url' => route('shop.product', $product->slug),
                'meta' => 'سخت‌افزار',
                'image' => $image,
                'price' => $price,
                'stock' => $stock,
            ];
        });
    }
}
