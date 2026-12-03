<?php

namespace Packages\Consultation\Services;

use Packages\Consultation\Models\ConsultationPricingRule;
use Packages\Consultation\Models\ConsultationTopic;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * موتور قیمت‌گذاری مشاوره — Rule-based، امن و قابل پیش‌بینی.
 *
 * الگوریتم (ترتیب قطعی و مستند):
 *  ۱) قیمت پایه از قوانین combo بر اساس «خاص‌بودن» (تعداد شرط‌های مطابق، بیشتر=اولویت بالاتر)
 *     سپس priority کوچک‌تر سپس id کوچک‌تر. شرط‌های خالی نادیده و شرط‌های پر باید مطابق باشند.
 *  ۲) در نبود combo: duration → meeting_type → topic (بیشترین قیمت بین موضوعات انتخابی)
 *  ۳) در نبود هیچ قانونی: قیمت پیش‌فرض تنظیمات. نبود آن = خطای پیکربندی شفاف.
 *  ۴) سرویس‌شارژ هر موضوع انتخابی (از دوم به بعد) از قوانین topic_surcharge.
 *  ۵) تخفیف‌ها (percent/fixed) روی جمع پایه + شارژها اعمال و سقف آن همان جمع است.
 */
class ConsultationPricingEngine
{
    /**
     * محاسبه قیمت — مبلغ ارسالی از مرورگر هرگز معتبر نیست؛ همیشه سمت سرور.
     *
     * @param  array<int, ConsultationTopic>  $topics  موضوعات انتخاب‌شده (به ترتیب انتخاب)
     * @return array{
     *     base: int, base_rule: ?string, surcharges: array<int, array{title: string, amount: int}>,
     *     discounts: array<int, array{title: string, amount: int, percent: bool}>,
     *     subtotal: int, total: int, rules: array<int, int>
     * }
     */
    public function quote(array $topics, $meetingType, int $durationMinutes, ?CarbonInterface $at = null): array
    {
        $at = $at ?? now();
        $topicIds = array_map(fn ($t) => $t->id, $topics);

        // نقشه مدت‌ها برای تطبیق بدون کوئری در حلقه
        $this->durationMap = DB::table('consultation_durations')->pluck('minutes', 'id')
            ->mapWithKeys(fn ($minutes, $id) => [(int) $id => (int) $minutes])->all();

        $rules = ConsultationPricingRule::query()
            ->active()
            ->where(function ($q) use ($at) {
                $q->whereNull('effective_from')->orWhere('effective_from', '<=', $at);
            })
            ->where(function ($q) use ($at) {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $at);
            })
            ->get();

        $usedRuleIds = [];

        // ---------- ۱ و ۲: قیمت پایه ----------
        $base = null;
        $baseRuleTitle = null;

        // Tier A: قوانین ترکیبی — بیشترین خاص‌بودن اول
        $combos = $rules->where('rule_type', ConsultationPricingRule::TYPE_COMBO)
            ->filter(fn (ConsultationPricingRule $rule) => $this->comboMatches($rule, $topicIds, $meetingType, $durationMinutes))
            ->sort(function ($a, $b) {
                $spec = $b->specificity() <=> $a->specificity();
                if ($spec !== 0) {
                    return $spec;
                }

                return [$a->priority, $a->id] <=> [$b->priority, $b->id];
            })
            ->values();

        if ($combos->isNotEmpty()) {
            $winner = $combos->first();
            $base = (int) $winner->amount;
            $baseRuleTitle = $winner->title;
            $usedRuleIds[] = $winner->id;
        }

        // Tier B..D: قوانین تک‌عاملی
        if ($base === null) {
            $durationRule = $rules->where('rule_type', ConsultationPricingRule::TYPE_DURATION)
                ->first(fn (ConsultationPricingRule $rule) => $rule->match_duration_id !== null
                    && $this->durationMatches($rule->match_duration_id, $durationMinutes));
            if ($durationRule) {
                $base = (int) $durationRule->amount;
                $baseRuleTitle = $durationRule->title;
                $usedRuleIds[] = $durationRule->id;
            }
        }

        if ($base === null) {
            $typeRule = $rules->where('rule_type', ConsultationPricingRule::TYPE_MEETING_TYPE)
                ->first(fn (ConsultationPricingRule $rule) => $rule->match_meeting_type_id !== null
                    && (int) $rule->match_meeting_type_id === (int) $meetingType->id);
            if ($typeRule) {
                $base = (int) $typeRule->amount;
                $baseRuleTitle = $typeRule->title;
                $usedRuleIds[] = $typeRule->id;
            }
        }

        if ($base === null) {
            // بین موضوعات انتخابی: بیشترین قیمت (قانون topic یا base_price خود موضوع)
            $candidates = [];
            foreach ($topics as $topic) {
                if ($topic->base_price !== null) {
                    $candidates[] = ['amount' => (int) $topic->base_price, 'title' => $topic->title];
                }
                $topicRule = $rules->where('rule_type', ConsultationPricingRule::TYPE_TOPIC)
                    ->first(fn (ConsultationPricingRule $rule) => (int) $rule->match_topic_id === (int) $topic->id);
                if ($topicRule) {
                    $candidates[] = ['amount' => (int) $topicRule->amount, 'title' => $topicRule->title];
                    $usedRuleIds[] = $topicRule->id;
                }
            }
            if ($candidates !== []) {
                usort($candidates, fn ($a, $b) => $b['amount'] <=> $a['amount']);
                $base = $candidates[0]['amount'];
                $baseRuleTitle = $candidates[0]['title'];
            }
        }

        if ($base === null) {
            $default = ConsultationSettings::defaultPrice();
            if ($default === null) {
                throw new \RuntimeException(
                    'قیمت‌گذاری پیکربندی نشده است: هیچ قانون قیمت مطابق برای این ترکیب وجود ندارد و قیمت پیش‌فرض نیز تعیین نشده است.'
                );
            }
            $base = $default;
            $baseRuleTitle = 'قیمت پیش‌فرض تنظیمات';
        }

        // ---------- ۴: هزینه اضافه موضوعات (از دوم به بعد) ----------
        $surcharges = [];
        $surchargeTotal = 0;
        $additionalTopics = array_slice($topics, 1);
        foreach ($additionalTopics as $topic) {
            $topicSurcharges = $rules->where('rule_type', ConsultationPricingRule::TYPE_TOPIC_SURCHARGE)
                ->filter(fn (ConsultationPricingRule $rule) => (int) $rule->match_topic_id === (int) $topic->id);
            foreach ($topicSurcharges as $rule) {
                $amount = (int) $rule->amount;
                $surcharges[] = ['title' => $rule->title, 'amount' => $amount];
                $surchargeTotal += $amount;
                $usedRuleIds[] = $rule->id;
            }
        }

        $subtotal = $base + $surchargeTotal;

        // ---------- ۵: تخفیف‌ها ----------
        $discounts = [];
        $discountTotal = 0;
        $discountRules = $rules->where('rule_type', ConsultationPricingRule::TYPE_DISCOUNT)
            ->filter(fn (ConsultationPricingRule $rule) => $this->comboMatches($rule, $topicIds, $meetingType, $durationMinutes, true));
        foreach ($discountRules as $rule) {
            if ($rule->amount_type === ConsultationPricingRule::AMOUNT_PERCENT) {
                $amount = (int) round($subtotal * min(100, max(0, $rule->amount)) / 100);
                $percent = true;
            } else {
                $amount = min($rule->amount, $subtotal);
                $percent = false;
            }
            if ($amount > 0) {
                $discounts[] = ['title' => $rule->title, 'amount' => $amount, 'percent' => $percent];
                $discountTotal += $amount;
                $usedRuleIds[] = $rule->id;
            }
        }

        $total = max(0, $subtotal - $discountTotal);

        return [
            'base' => (int) $base,
            'base_rule' => $baseRuleTitle,
            'surcharges' => $surcharges,
            'discounts' => $discounts,
            'subtotal' => $subtotal,
            'total' => $total,
            'rules' => array_values(array_unique($usedRuleIds)),
        ];
    }

    /**
     * تطبیق شرط‌های یک قانون ترکیبی/تخفیف با انتخاب فعلی.
     * شرط خالی = بدون شرط؛ شرط پر باید کاملاً مطابق باشد.
     */
    private function comboMatches(ConsultationPricingRule $rule, array $selectedTopicIds, $meetingType, int $durationMinutes, bool $forDiscount = false): bool
    {
        // شرط موضوعات قانون: همه موضوعات قانون باید در انتخاب مشتری باشد
        if (! $forDiscount && $rule->match_topics !== null && is_array($rule->match_topics) && count($rule->match_topics) > 0) {
            foreach ($rule->match_topics as $topicId) {
                if (! in_array((int) $topicId, array_map('intval', $selectedTopicIds), true)) {
                    return false;
                }
            }
        }

        // برای تخفیف: اگر موضوع مشخص شده، حداقل یکی از آن موضوعات انتخاب شده باشد
        if ($forDiscount && $rule->match_topics !== null && is_array($rule->match_topics) && count($rule->match_topics) > 0) {
            $intersection = array_intersect(array_map('intval', $rule->match_topics), array_map('intval', $selectedTopicIds));
            if ($intersection === []) {
                return false;
            }
        }

        if ($rule->match_topic_id !== null && ! in_array((int) $rule->match_topic_id, array_map('intval', $selectedTopicIds), true)) {
            return false;
        }

        if ($rule->match_duration_id !== null) {
            if (($this->durationMap[(int) $rule->match_duration_id] ?? null) !== $durationMinutes) {
                return false;
            }
        }

        if ($rule->match_meeting_type_id !== null && (int) $rule->match_meeting_type_id !== (int) $meetingType->id) {
            return false;
        }

        return true;
    }

    private function durationMatches(int $durationId, int $durationMinutes): bool
    {
        return ($this->durationMap[(int) $durationId] ?? null) === $durationMinutes;
    }

    /** @var array<int, int> */
    private array $durationMap = [];
}
