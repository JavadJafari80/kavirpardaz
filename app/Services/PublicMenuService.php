<?php

namespace App\Services;

use App\Models\PricingPlan;
use App\Models\Product;

/**
 * Builds the public mega menu from the catalog tables only — no hardcoded
 * product links. Visibility (show_in_menu), display title (menu_title),
 * grouping (product category) and order (sort_order) are all managed from
 * the admin panel.
 */
class PublicMenuService
{
    /**
     * @return array<int, array{title: string, icon: string, items: array<int, array{label: string, url: string, description: string|null}>}>
     */
    public function megaMenuGroups(): array
    {
        $products = Product::query()
            ->active()
            ->where('show_in_menu', true)
            ->whereHas('activePricingPlan')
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
                'url' => route('products.price', ['slug' => $product->slug]),
                'description' => $product->short_description,
            ];
        }

        // Column order follows the category sort order managed by the admin.
        uasort($groups, fn ($a, $b) => [$a['sort'], $a['title']] <=> [$b['sort'], $b['title']]);

        return array_values($groups);
    }

    private function planLabel(PricingPlan $plan): string
    {
        return $plan->name ?: ($plan->badge ?: $plan->level ?: $plan->slug);
    }
}
