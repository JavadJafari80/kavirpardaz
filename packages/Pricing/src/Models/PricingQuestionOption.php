<?php

namespace Packages\Pricing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One selectable answer of a bundle question. Boolean questions carry two
 * options (بله / خیر) so answer actions can target both branches uniformly.
 */
class PricingQuestionOption extends Model
{
    public const VALUE_YES = 'yes';

    public const VALUE_NO = 'no';

    protected $fillable = [
        'pricing_question_id',
        'label',
        'description',
        'value',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'pricing_question_id' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(PricingQuestion::class, 'pricing_question_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(PricingAnswerAction::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
