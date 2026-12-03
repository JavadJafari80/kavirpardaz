<?php

namespace Packages\Consultation\Http\Livewire;

use Packages\Consultation\Models\ConsultationDuration;
use Packages\Consultation\Models\ConsultationMeetingType;
use Packages\Consultation\Models\ConsultationPricingRule;
use Packages\Consultation\Models\ConsultationTopic;
use App\Services\ActivityLogger;
use Packages\Consultation\Services\ConsultationPricingEngine;
use Livewire\Attributes\Layout;
use Livewire\Component;

class PricingRuleManager extends Component
{
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $title = '';

    public string $rule_type = 'duration';

    public $match_duration_id = '';

    public $match_meeting_type_id = '';

    public $match_topic_id = '';

    /** @var int[] موضوعات قانون ترکیبی */
    public array $match_topics = [];

    public $amount = '';

    public string $amount_type = 'fixed';

    public int $priority = 100;

    public $effective_from = '';

    public $effective_to = '';

    public bool $is_active = true;

    // پیش‌نمایش محاسبه
    public array $preview_topic_ids = [];

    public string $preview_type_key = '';

    public ?int $preview_duration_id = null;

    public ?array $preview = null;

    public ?string $preview_error = null;

    public function openCreate(string $type = 'duration'): void
    {
        $this->resetForm();
        $this->rule_type = $type;
        $this->editingId = null;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $rule = ConsultationPricingRule::findOrFail($id);
        $this->editingId = $id;
        $this->title = $rule->title;
        $this->rule_type = $rule->rule_type;
        $this->match_duration_id = $rule->match_duration_id ?? '';
        $this->match_meeting_type_id = $rule->match_meeting_type_id ?? '';
        $this->match_topic_id = $rule->match_topic_id ?? '';
        $this->match_topics = is_array($rule->match_topics) ? array_map('intval', $rule->match_topics) : [];
        $this->amount = $rule->amount;
        $this->amount_type = $rule->amount_type;
        $this->priority = $rule->priority;
        $this->effective_from = $rule->effective_from?->format('Y-m-d\TH:i') ?? '';
        $this->effective_to = $rule->effective_to?->format('Y-m-d\TH:i') ?? '';
        $this->is_active = $rule->is_active;
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $needsTopic = in_array($this->rule_type, ['topic', 'topic_surcharge'], true);

        $this->validate([
            'title' => 'required|string|max:150',
            'rule_type' => 'required|in:combo,duration,meeting_type,topic,topic_surcharge,discount',
            'amount' => 'required|integer|min:0',
            'amount_type' => 'required|in:fixed,percent',
            'priority' => 'integer|min:1|max:9999',
            'match_topic_id' => $needsTopic ? 'required|exists:consultation_topics,id' : 'nullable|exists:consultation_topics,id',
        ], [
            'title.required' => 'عنوان قانون الزامی است.',
            'amount.required' => 'مبلغ الزامی است.',
            'match_topic_id.required' => 'برای این نوع قانون، انتخاب موضوع الزامی است.',
        ]);

        $data = [
            'title' => $this->title,
            'rule_type' => $this->rule_type,
            'match_duration_id' => $this->match_duration_id !== '' ? $this->match_duration_id : null,
            'match_meeting_type_id' => $this->match_meeting_type_id !== '' ? $this->match_meeting_type_id : null,
            'match_topic_id' => $this->match_topic_id !== '' ? $this->match_topic_id : null,
            'match_topics' => $this->match_topics ?: null,
            'amount' => (int) $this->amount,
            'amount_type' => $this->amount_type,
            'priority' => $this->priority,
            'effective_from' => $this->effective_from ?: null,
            'effective_to' => $this->effective_to ?: null,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            $rule = ConsultationPricingRule::findOrFail($this->editingId);
            $rule->update($data);
            ActivityLogger::log('update', 'ویرایش قانون قیمت‌گذاری: '.$rule->title, 'consultation');
        } else {
            $rule = ConsultationPricingRule::create($data);
            ActivityLogger::log('create', 'ایجاد قانون قیمت‌گذاری: '.$rule->title, 'consultation');
        }

        $this->showForm = false;
        $this->resetForm();
        session()->flash('success', 'قانون قیمت‌گذاری ذخیره شد.');
    }

    public function toggleActive(int $id): void
    {
        $rule = ConsultationPricingRule::findOrFail($id);
        $rule->update(['is_active' => ! $rule->is_active]);
        ActivityLogger::log('update', 'تغییر وضعیت قانون قیمت‌گذاری: '.$rule->title, 'consultation');
    }

    public function delete(int $id): void
    {
        $rule = ConsultationPricingRule::findOrFail($id);
        ActivityLogger::log('delete', 'حذف قانون قیمت‌گذاری: '.$rule->title, 'consultation');
        $rule->delete();
        session()->flash('success', 'قانون حذف شد.');
    }

    public function runPreview(): void
    {
        $this->preview_error = null;
        $this->preview = null;

        try {
            $topics = ConsultationTopic::active()->whereIn('id', $this->preview_topic_ids)->get()
                ->sortBy(fn ($t) => array_search($t->id, $this->preview_topic_ids))->values()->all();
            $type = ConsultationMeetingType::where('key', $this->preview_type_key)->firstOrFail();
            $duration = ConsultationDuration::active()->findOrFail($this->preview_duration_id);

            $this->preview = app(ConsultationPricingEngine::class)->quote($topics, $type, $duration->minutes);
        } catch (\Throwable $e) {
            $this->preview_error = $e->getMessage();
        }
    }

    private function resetForm(): void
    {
        $this->title = '';
        $this->rule_type = 'duration';
        $this->match_duration_id = '';
        $this->match_meeting_type_id = '';
        $this->match_topic_id = '';
        $this->match_topics = [];
        $this->amount = '';
        $this->amount_type = 'fixed';
        $this->priority = 100;
        $this->effective_from = '';
        $this->effective_to = '';
        $this->is_active = true;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.consultation.pricing-rule-manager', [
            'rules' => ConsultationPricingRule::orderBy('rule_type')->orderBy('priority')->orderBy('id')->get(),
            'durations' => ConsultationDuration::active()->get(),
            'meetingTypes' => ConsultationMeetingType::orderBy('sort_order')->get(),
            'topics' => ConsultationTopic::active()->get(),
            'ruleTypes' => ConsultationPricingRule::RULE_TYPES,
        ])->layout('admin.layouts.master');
    }
}
