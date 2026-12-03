<?php

namespace Packages\Pricing\Models;

use Packages\Catalog\Models\Product;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A bundle-builder question (Sepidar Cloud custom bundle style).
 *
 * Questions belong to a product and their answers drive module auto-selection
 * through structured answer actions — never through stored PHP code.
 */
class PricingQuestion extends Model
{
    public const TYPE_SINGLE_CHOICE = 'single_choice';

    public const TYPE_BOOLEAN = 'boolean';

    public const TYPE_USER_COUNT = 'user_count';

    public const TYPES = [
        self::TYPE_SINGLE_CHOICE => 'انتخاب یک گزینه',
        self::TYPE_BOOLEAN => 'بله / خیر',
        self::TYPE_USER_COUNT => 'تعداد کاربران',
    ];

    protected $fillable = [
        'product_id',
        'code',
        'question',
        'help_text',
        'input_type',
        'visibility_rules',
        'visibility_mode',
        'target_option_id',
        'is_required',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'target_option_id' => 'integer',
        'visibility_rules' => 'array',
        'visibility_mode' => 'string',
        'is_required' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(PricingQuestionOption::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function activeOptions(): HasMany
    {
        return $this->options()->where('is_active', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Structured visibility rules:
     * [{question: "path", operator: "in"|"not_in", values: ["trade", ...]}]
     *
     * @return array<int, array{question: string, operator: string, values: array<int, string>}>
     */
    public function visibilityRuleSet(): array
    {
        $rules = [];

        foreach ((array) ($this->visibility_rules ?? []) as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $question = trim((string) ($rule['question'] ?? ''));
            $values = array_values(array_filter(array_map('strval', (array) ($rule['values'] ?? []))));
            $operator = ($rule['operator'] ?? 'in') === 'not_in' ? 'not_in' : 'in';

            if ($question !== '' && $values !== []) {
                $rules[] = ['question' => $question, 'operator' => $operator, 'values' => $values];
            }
        }

        return $rules;
    }

    public function isBoolean(): bool
    {
        return $this->input_type === self::TYPE_BOOLEAN;
    }

    public function isUserCount(): bool
    {
        return $this->input_type === self::TYPE_USER_COUNT;
    }
}
