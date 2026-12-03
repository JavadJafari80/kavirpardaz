<?php

namespace Packages\Pricing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A structured auto-selection rule: choosing this answer option selects or
 * deselects a module of the bundle plan. All rules live in the database —
 * no PHP code is stored or evaluated.
 */
class PricingAnswerAction extends Model
{
    public const TYPE_SELECT_MODULE = 'select_module';

    public const TYPE_DESELECT_MODULE = 'deselect_module';

    public const TYPES = [
        self::TYPE_SELECT_MODULE => 'انتخاب سیستم',
        self::TYPE_DESELECT_MODULE => 'حذف سیستم',
    ];

    protected $fillable = [
        'pricing_question_option_id',
        'action_type',
        'target_module_id',
        'sort_order',
    ];

    protected $casts = [
        'pricing_question_option_id' => 'integer',
        'target_module_id' => 'integer',
        'sort_order' => 'integer',
    ];

    public function questionOption(): BelongsTo
    {
        return $this->belongsTo(PricingQuestionOption::class, 'pricing_question_option_id');
    }

    public function targetModule(): BelongsTo
    {
        return $this->belongsTo(PricingModule::class, 'target_module_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereHas('questionOption', fn (Builder $q) => $q->where('is_active', true));
    }
}
