<?php

namespace Packages\Site\Services;

use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use Packages\Store\Models\StoreCategory;
use Packages\Store\Models\StoreProduct;

/**
 * Builds the public mega menus from catalog / store tables — no hardcoded
 * product links. Software visibility (show_in_menu) and grouping come from
 * the admin panel; hardware groups come from active store categories.
 */
class PublicMenuService
{
    /**
     * @return array<int, array{title: string, icon: string, items: array<int, array{label: string, url: string, description: string|null}>}>
     */
    public function megaMenuGroups(): array
    {
        $products = Product::query()
            ->published()
            ->where('show_in_menu', true)
            ->where(function ($query) {
                $query->whereHas('activePricingPlan')
                    ->orWhere('calculator_type', Product::CALCULATOR_INQUIRY)
                    ->orWhere('calculator_type', Product::CALCULATOR_FIXED)
                    ->orWhere('price_type', Product::PRICE_INQUIRY);
            })
            ->with([
                'category',
                'pricingPlans' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id'),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $groups = [];

        foreach ($products as $product) {
            $category = $product->category;

            if ($category && $category->is_active) {
                $groupKey = 'category-'.$category->id;

                if (! isset($groups[$groupKey])) {
                    $groups[$groupKey] = [
                        'title' => $category->menuLabel(),
                        'icon' => $category->icon ?: 'fas fa-box',
                        'sort' => $category->sort_order,
                        'items' => [],
                    ];
                }
            } else {
                $groupKey = 'other';

                if (! isset($groups[$groupKey])) {
                    $groups[$groupKey] = [
                        'title' => 'محصولات',
                        'icon' => 'fas fa-box',
                        'sort' => 999,
                        'items' => [],
                    ];
                }
            }

            if ($product->isInquiryOnly()) {
                $groups[$groupKey]['items'][] = [
                    'label' => $product->menuLabel(),
                    'url' => $product->publicUrl(),
                    'description' => $product->short_description,
                ];

                continue;
            }

            if ($product->calculator_type === Product::CALCULATOR_CLOUD) {
                // Subscription products are represented by their ready plans,
                // each linking to the cloud calculator with a plan anchor.
                foreach ($product->pricingPlans as $plan) {
                    $groups[$groupKey]['items'][] = [
                        'label' => $this->planLabel($plan),
                        'url' => route('products.price', ['slug' => $product->slug]).'#plan-'.str_replace('_', '-', $plan->slug),
                        'description' => $plan->description,
                    ];
                }

                continue;
            }

            $groups[$groupKey]['items'][] = [
                'label' => $product->menuLabel(),
                'url' => $product->publicUrl(),
                'description' => $product->short_description,
            ];
        }

        // Column order follows the category sort order managed by the admin.
        uasort($groups, fn ($a, $b) => [$a['sort'], $a['title']] <=> [$b['sort'], $b['title']]);

        return array_values($groups);
    }

    /**
     * Hardware mega menu: root store categories with child categories (or top products).
     *
     * @return array<int, array{title: string, icon: string, items: array<int, array{label: string, url: string, description: string|null}>}>
     */
    public function hardwareMegaMenuGroups(): array
    {
        $roots = StoreCategory::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with([
                'children' => fn ($q) => $q
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $groups = [];

        foreach ($roots as $root) {
            $items = [];

            if ($root->children->isNotEmpty()) {
                foreach ($root->children as $child) {
                    $items[] = [
                        'label' => $child->name,
                        'url' => route('shop.category', $child->slug),
                        'description' => $child->description
                            ? \Illuminate\Support\Str::limit(strip_tags($child->description), 48)
                            : null,
                    ];
                }
            } else {
                $products = StoreProduct::query()
                    ->where('publish_status', StoreProduct::PUBLISH_PUBLISHED)
                    ->where('show_in_shop', true)
                    ->whereHas('categories', fn ($q) => $q->where('store_categories.id', $root->id))
                    ->orderByDesc('is_featured')
                    ->orderBy('name')
                    ->limit(6)
                    ->get(['id', 'name', 'slug', 'short_description']);

                foreach ($products as $product) {
                    $items[] = [
                        'label' => $product->name,
                        'url' => route('shop.product', $product->slug),
                        'description' => $product->short_description
                            ? \Illuminate\Support\Str::limit(strip_tags($product->short_description), 48)
                            : null,
                    ];
                }
            }

            if ($items === []) {
                $items[] = [
                    'label' => 'مشاهده '.$root->name,
                    'url' => route('shop.category', $root->slug),
                    'description' => null,
                ];
            }

            $groups[] = [
                'title' => $root->name,
                'icon' => 'fas fa-microchip',
                'sort' => $root->sort_order,
                'items' => $items,
            ];
        }

        if ($groups === []) {
            $groups[] = [
                'title' => 'فروشگاه سخت‌افزار',
                'icon' => 'fas fa-store',
                'sort' => 0,
                'items' => [
                    [
                        'label' => 'ورود به فروشگاه',
                        'url' => route('shop.index'),
                        'description' => 'تجهیزات، قطعات و لوازم جانبی',
                    ],
                ],
            ];
        }

        return $groups;
    }

    private function planLabel(PricingPlan $plan): string
    {
        return $plan->name ?: ($plan->badge ?: $plan->level ?: $plan->slug);
    }
}
