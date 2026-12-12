<?php

namespace Packages\Pricing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PricingPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'pricing_plan_id',
        'name',
        'discount_percent',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'pricing_plan_id' => 'integer',
        'discount_percent' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class, 'pricing_plan_id');
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(
            PricingModule::class,
            'pricing_package_module',
            'pricing_package_id',
            'pricing_module_id'
        )->orderBy('category')->orderBy('sort_order')->orderBy('pricing_modules.id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
