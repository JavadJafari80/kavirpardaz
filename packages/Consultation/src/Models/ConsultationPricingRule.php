<?php

namespace Packages\Consultation\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * قوانین قیمت‌گذاری — ساختار امن Rule-based (بدون eval یا کد ذخیره‌شده)
 *
 * rule_type:
 *   combo          → قیمت پایه برای ترکیب مشخص (موضوع + نوع + مدت)
 *   duration       → قیمت پایه بر اساس مدت
 *   meeting_type   → قیمت پایه بر اساس نوع برگزاری
 *   topic          → قیمت پایه بر اساس موضوع
 *   topic_surcharge → هزینه اضافه هر موضوع انتخاب‌شده به‌عنوان موضوع دوم به بعد
 *   discount       → تخفیف درصدی یا مبلغ ثابت
 */
class ConsultationPricingRule extends Model
{
    public const TYPE_COMBO = 'combo';

    public const TYPE_DURATION = 'duration';

    public const TYPE_MEETING_TYPE = 'meeting_type';

    public const TYPE_TOPIC = 'topic';

    public const TYPE_TOPIC_SURCHARGE = 'topic_surcharge';

    public const TYPE_DISCOUNT = 'discount';

    public const RULE_TYPES = [
        self::TYPE_COMBO => 'قیمت ترکیبی (موضوع/نوع/مدت)',
        self::TYPE_DURATION => 'قیمت بر اساس مدت',
        self::TYPE_MEETING_TYPE => 'قیمت بر اساس نوع برگزاری',
        self::TYPE_TOPIC => 'قیمت بر اساس موضوع',
        self::TYPE_TOPIC_SURCHARGE => 'هزینه اضافه موضوع',
        self::TYPE_DISCOUNT => 'تخفیف',
    ];

    public const AMOUNT_FIXED = 'fixed';

    public const AMOUNT_PERCENT = 'percent';

    protected $fillable = [
        'title',
        'rule_type',
        'match_duration_id',
        'match_meeting_type_id',
        'match_topic_id',
        'match_topics',
        'amount',
        'amount_type',
        'priority',
        'effective_from',
        'effective_to',
        'is_active',
    ];

    protected $casts = [
        'match_topics' => 'array',
        'amount' => 'integer',
        'priority' => 'integer',
        'effective_from' => 'datetime',
        'effective_to' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * تعداد شرط‌های مشخص‌شده — معیار خاص‌بودن قانون (بیشتر = اولویت بالاتر در همان tier)
     */
    public function specificity(): int
    {
        return ($this->match_topics !== null && count($this->match_topics) > 0 ? 1 : 0)
            + ($this->match_topic_id ? 1 : 0)
            + ($this->match_duration_id ? 1 : 0)
            + ($this->match_meeting_type_id ? 1 : 0);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('priority')->orderBy('id');
    }
}
