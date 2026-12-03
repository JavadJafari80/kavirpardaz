<?php

namespace Packages\Catalog\Services;

use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductDependencyRule;
use Illuminate\Validation\ValidationException;

class ProductDependencyService
{
    /**
     * Validate a product selection against all active dependency rules.
     *
     * @param  array<int, int>  $selections  product_id => quantity
     * @return array{required: int[], auto_added: int[]}
     *
     * @throws ValidationException
     */
    public function validateSelection(array $selections): array
    {
        $selections = array_filter($selections, fn ($qty) => (int) $qty > 0);

        $selectedIds = array_keys($selections);
        $products = Product::whereIn('id', $selectedIds)->where('is_active', true)->get()->keyBy('id');

        foreach ($selectedIds as $productId) {
            if (! isset($products[$productId])) {
                throw ValidationException::withMessages([
                    'products' => "محصول با شناسه {$productId} یافت نشد یا غیرفعال است.",
                ]);
            }
        }

        $rules = ProductDependencyRule::whereIn('source_product_id', $selectedIds)
            ->where('is_active', true)
            ->get();

        $required = [];
        $errors = [];

        foreach ($rules as $rule) {
            $sourceId = $rule->source_product_id;
            $sourceQty = $selections[$sourceId] ?? 0;

            switch ($rule->relation_type) {
                case ProductDependencyRule::REL_REQUIRES:
                    $targetId = (int) $rule->target_product_id;

                    if (! in_array($targetId, $selectedIds, true)) {
                        $required[] = $targetId;

                        // Optional features are soft requirements: they are auto-added
                        // rather than blocking the selection. Subsystems and other
                        // product types require the target explicitly.
                        if ($products[$sourceId]->type !== Product::TYPE_OPTIONAL_FEATURE) {
                            $target = Product::find($targetId);
                            $errors[] = 'برای انتخاب «'.$products[$sourceId]->name.'»، نیاز به انتخاب «'.($target ? $target->name : 'محصول نامشخص').'» است.';
                        }
                    } elseif ((int) ($selections[$targetId] ?? 0) < 1) {
                        $errors[] = 'برای «'.$products[$sourceId]->name.'»، تعداد «'.($target ? $target->name : '').'» باید حداقل یک باشد.';
                    }
                    break;

                case ProductDependencyRule::REL_EXCLUDES:
                case ProductDependencyRule::REL_MUTUALLY_EXCLUSIVE:
                    $targetId = (int) $rule->target_product_id;

                    if (in_array($targetId, $selectedIds, true)) {
                        $target = Product::find($targetId);
                        $errors[] = 'محصولات «'.$products[$sourceId]->name.'» و «'.($target ? $target->name : '').'» نمی‌توانند به همزمان انتخاب شوند.';
                    }
                    break;

                case ProductDependencyRule::REL_REQUIRES_PACKAGE:
                    break;

                case ProductDependencyRule::REL_MIN_QUANTITY:
                    $min = (int) ($rule->min_quantity ?? 0);

                    if ($sourceQty > 0 && $sourceQty < $min) {
                        $errors[] = 'تعداد «'.$products[$sourceId]->name.'» نمی‌تواند کمتر از '.$min.' باشد.';
                    }
                    break;

                case ProductDependencyRule::REL_MAX_QUANTITY:
                    $max = (int) ($rule->max_quantity ?? 0);

                    if ($sourceQty > $max) {
                        $errors[] = 'تعداد «'.$products[$sourceId]->name.'» نمی‌تواند بیشتر از '.$max.' باشد.';
                    }
                    break;
            }
        }

        if (count($errors) > 0) {
            throw ValidationException::withMessages(['dependencies' => $errors]);
        }

        // Transitively resolve required products (walk the full requires graph).
        $allRequiresRules = ProductDependencyRule::where('relation_type', ProductDependencyRule::REL_REQUIRES)
            ->where('is_active', true)
            ->get();

        $resolved = $this->resolveRequired($selectedIds, $allRequiresRules);

        return [
            'required' => array_values(array_unique($resolved)),
            'auto_added' => array_values(array_diff($resolved, $selectedIds)),
        ];
    }

    /**
     * Check whether adding a "requires" edge would create a circular dependency.
     */
    public function wouldCreateCycle(int $sourceId, int $targetId): bool
    {
        if ($sourceId === $targetId) {
            return true;
        }

        $edges = ProductDependencyRule::where('relation_type', ProductDependencyRule::REL_REQUIRES)
            ->where('is_active', true)
            ->where('target_product_id', '!=', null)
            ->pluck('target_product_id', 'source_product_id')
            ->toArray();

        $edges[$sourceId] = $targetId;

        return $this->hasCycle($edges, $sourceId);
    }

    public function getDependents(int $productId): array
    {
        return ProductDependencyRule::where('target_product_id', $productId)
            ->where('is_active', true)
            ->with('sourceProduct')
            ->get()
            ->map(fn ($rule) => $rule->sourceProduct)
            ->filter()
            ->values()
            ->all();
    }

    public function getDependencies(int $productId): array
    {
        return ProductDependencyRule::where('source_product_id', $productId)
            ->where('is_active', true)
            ->with(['targetProduct', 'targetPackage'])
            ->get()
            ->all();
    }

    /**
     * Detect an existing cycle in the requires graph and return the cycle path.
     *
     * @return array<int>|null
     */
    public function detectCycle(): ?array
    {
        $edges = ProductDependencyRule::where('relation_type', ProductDependencyRule::REL_REQUIRES)
            ->where('is_active', true)
            ->where('target_product_id', '!=', null)
            ->pluck('target_product_id', 'source_product_id')
            ->toArray();

        foreach (array_keys($edges) as $start) {
            $path = $this->findCycleFrom($edges, $start);

            if ($path !== null) {
                return $path;
            }
        }

        return null;
    }

    private function resolveRequired(array $selectedIds, \Illuminate\Support\Collection $rules): array
    {
        $resolved = $selectedIds;
        $visited = [];
        $queue = $selectedIds;

        while (count($queue) > 0) {
            $current = array_shift($queue);

            if (isset($visited[$current])) {
                continue;
            }

            $visited[$current] = true;

            foreach ($rules as $rule) {
                if ($rule->source_product_id !== $current) {
                    continue;
                }

                if ($rule->relation_type !== ProductDependencyRule::REL_REQUIRES) {
                    continue;
                }

                $target = (int) $rule->target_product_id;

                if ($target && ! in_array($target, $resolved, true)) {
                    $resolved[] = $target;
                    $queue[] = $target;
                }
            }
        }

        return $resolved;
    }

    private function hasCycle(array $edges, int $start): bool
    {
        $color = []; // 0 = unvisited, 1 = in progress, 2 = done

        return $this->dfs($edges, $start, $color);
    }

    private function dfs(array $edges, int $node, array &$color): bool
    {
        if (! isset($color[$node])) {
            $color[$node] = 1;
        } elseif ($color[$node] === 2) {
            return false;
        } else {
            return true;
        }

        $next = $edges[$node] ?? null;

        if ($next !== null) {
            if ($this->dfs($edges, $next, $color)) {
                return true;
            }
        }

        $color[$node] = 2;

        return false;
    }

    private function findCycleFrom(array $edges, int $start): ?array
    {
        $visited = [];
        $path = [];
        $node = $start;

        while ($node !== null && ! isset($visited[$node])) {
            $visited[$node] = true;
            $path[] = $node;
            $node = $edges[$node] ?? null;

            if ($node !== null && in_array($node, $path, true)) {
                return array_slice($path, array_search($node, $path, true));
            }
        }

        return null;
    }
}
