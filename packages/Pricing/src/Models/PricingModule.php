<?php

namespace Packages\Pricing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PricingModule extends Model
{
    use HasFactory;

    protected $fillable = [
        'pricing_plan_id',
        'name',
        'code',
        'description',
        'category',
        'price',
        'discount_percent',
        'billing_mode',
        'is_required',
        'prerequisite_ids',
        'disabled_by_module_ids',
        'is_default_selected',
        'is_promo_excluded',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'pricing_plan_id' => 'integer',
        'price' => 'decimal:2',
        'discount_percent' => 'integer',
        'billing_mode' => 'string',
        'is_required' => 'boolean',
        'prerequisite_ids' => 'array',
        'disabled_by_module_ids' => 'array',
        'is_default_selected' => 'boolean',
        'is_promo_excluded' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class, 'pricing_plan_id');
    }

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(
            PricingPackage::class,
            'pricing_package_module',
            'pricing_module_id',
            'pricing_package_id'
        );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Prerequisites are stored as groups. Every group must be satisfied and
     * one selected module inside a group is enough (OR inside a group).
     *
     * @return array<int, array<int, int>>
     */
    public function prerequisiteGroups(): array
    {
        $groups = [];

        foreach ((array) ($this->prerequisite_ids ?? []) as $item) {
            $ids = is_array($item) ? array_map('intval', $item) : [(int) $item];
            $ids = array_values(array_unique(array_filter($ids, fn ($id) => $id > 0)));

            if ($ids !== []) {
                $groups[] = $ids;
            }
        }

        return $groups;
    }

    /**
     * @return array<int, int>
     */
    public function prerequisiteIds(): array
    {
        $ids = [];

        foreach ($this->prerequisiteGroups() as $group) {
            foreach ($group as $id) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Modules that make this module unavailable while any of them is selected.
     *
     * @return array<int, int>
     */
    public function disabledByModuleIds(): array
    {
        $ids = array_map('intval', (array) ($this->disabled_by_module_ids ?? []));
        $ids = array_values(array_unique(array_filter($ids, fn ($id) => $id > 0)));

        return array_values(array_diff($ids, [(int) $this->id]));
    }

    public function isSelectedByDefault(): bool
    {
        return $this->is_required || $this->is_default_selected;
    }

    public function isRecurring(): bool
    {
        return $this->billing_mode === PricingPlan::BILLING_MONTHLY;
    }

    public function hasDiscount(): bool
    {
        return (int) ($this->discount_percent ?? 0) > 0;
    }

    /**
     * List price after the per-module promotional discount.
     */
    public function effectiveUnitPrice(): string
    {
        return $this->applyDiscountPercent((string) bcadd((string) $this->price, '0', 2));
    }

    public function applyDiscountPercent(string $price): string
    {
        $percent = max(0, min(100, (int) ($this->discount_percent ?? 0)));

        if ($percent <= 0) {
            return $price;
        }

        if ($percent >= 100) {
            return '0.00';
        }

        $discount = bcdiv(bcmul($price, (string) $percent, 4), '100', 2);

        return bcsub($price, $discount, 2);
    }
}
