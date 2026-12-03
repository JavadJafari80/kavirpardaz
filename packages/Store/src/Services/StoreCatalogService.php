<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreProduct;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StoreCatalogService
{
    public function paginate(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = StoreProduct::query()
            ->shopVisible()
            ->with(['brand', 'primaryImage', 'categories'])
            ->withAvg(['reviews as avg_rating' => fn ($q) => $q->where('status', 'approved')], 'rating');

        if (! empty($filters['q'])) {
            $q = '%'.trim($filters['q']).'%';
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', $q)
                    ->orWhere('sku', 'like', $q)
                    ->orWhere('short_description', 'like', $q);
            });
        }

        if (! empty($filters['brand_id'])) {
            $query->where('brand_id', (int) $filters['brand_id']);
        }

        if (! empty($filters['category_id'])) {
            $categoryId = (int) $filters['category_id'];
            $query->whereHas('categories', fn ($q) => $q->where('store_categories.id', $categoryId));
        }

        if (! empty($filters['on_sale'])) {
            $query->whereNotNull('sale_price')
                ->where(function ($q) {
                    $q->whereNull('sale_starts_at')->orWhere('sale_starts_at', '<=', now());
                })
                ->where(function ($q) {
                    $q->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>=', now());
                });
        }

        if (! empty($filters['in_stock'])) {
            $query->where(function ($q) {
                $q->where('manage_stock', false)
                    ->orWhere('stock_qty', '>', 0)
                    ->orWhere('allow_backorder', true);
            });
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $query->whereRaw('COALESCE(sale_price, regular_price) >= ?', [(float) $filters['min_price']]);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $query->whereRaw('COALESCE(sale_price, regular_price) <= ?', [(float) $filters['max_price']]);
        }

        if (! empty($filters['attribute_value_ids']) && is_array($filters['attribute_value_ids'])) {
            foreach ($filters['attribute_value_ids'] as $valueId) {
                if ($valueId === '' || $valueId === null) {
                    continue;
                }
                $query->whereHas('attributeValues', fn ($q) => $q->where('attribute_value_id', (int) $valueId));
            }
        }

        $sort = $filters['sort'] ?? 'newest';
        match ($sort) {
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, regular_price) asc'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, regular_price) desc'),
            'bestsellers', 'popular' => $query->orderByDesc('sales_count'),
            'featured' => $query->orderByDesc('is_featured')->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };

        $perPage = in_array((int) $perPage, [12, 24, 48], true) ? (int) $perPage : 12;

        return $query->paginate($perPage)->withQueryString();
    }
}
