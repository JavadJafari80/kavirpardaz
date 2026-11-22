<?php

namespace App\Livewire\Admin\Settings;

use App\Models\SmsPattern;
use App\Services\ActivityLogger;
use App\Services\Sms\SmsPatternCatalog;
use App\Services\Sms\SmsPatternDispatcher;
use App\Services\Sms\SmsSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class SmsPatternManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $filterCategory = '';

    public string $filterStatus = '';

    public string $filterApproval = '';

    public bool $showForm = false;

    public bool $showDetail = false;

    public bool $showTest = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $slug = '';

    public string $category = SmsPatternCatalog::CAT_AUTH;

    public string $event_key = '';

    public string $description = '';

    public string $smsir_template_id = '';

    public string $sample_text = '';

    public string $delivery_mode = SmsPattern::MODE_VERIFY;

    public string $approval_status = SmsPattern::APPROVAL_DRAFT;

    public bool $is_active = false;

    /** @var array<int, array{name: string, label: string, example: string}> */
    public array $variables = [];

    public string $test_mobile = '';

    public string $test_vars_json = '{}';

    public string $flashMessage = '';

    public string $flashType = 'success';

    protected $queryString = [
        'search' => ['except' => ''],
        'filterCategory' => ['except' => ''],
        'filterStatus' => ['except' => ''],
        'filterApproval' => ['except' => ''],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
        $this->showDetail = false;
        $this->showTest = false;
    }

    public function openEdit(int $id): void
    {
        $pattern = SmsPattern::query()->findOrFail($id);
        $this->editingId = $pattern->id;
        $this->title = $pattern->title;
        $this->slug = $pattern->slug;
        $this->category = $pattern->category;
        $this->event_key = (string) $pattern->event_key;
        $this->description = (string) $pattern->description;
        $this->smsir_template_id = $pattern->smsir_template_id ? (string) $pattern->smsir_template_id : '';
        $this->sample_text = (string) $pattern->sample_text;
        $this->delivery_mode = $pattern->delivery_mode;
        $this->approval_status = $pattern->approval_status;
        $this->is_active = (bool) $pattern->is_active;
        $this->variables = array_values($pattern->variables ?? []);
        if ($this->variables === []) {
            $this->variables = [['name' => '', 'label' => '', 'example' => '']];
        }
        $this->showForm = true;
        $this->showDetail = false;
        $this->showTest = false;
    }

    public function openDetail(int $id): void
    {
        $this->editingId = $id;
        $this->showDetail = true;
        $this->showForm = false;
        $this->showTest = false;
    }

    public function openTest(int $id): void
    {
        $this->editingId = $id;
        $pattern = SmsPattern::query()->findOrFail($id);
        $examples = [];
        foreach ($pattern->variables ?? [] as $row) {
            $name = (string) ($row['name'] ?? '');
            if ($name !== '') {
                $examples[$name] = (string) ($row['example'] ?? 'TEST');
            }
        }
        $this->test_vars_json = json_encode($examples, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?: '{}';
        $this->test_mobile = '';
        $this->showTest = true;
        $this->showForm = false;
        $this->showDetail = false;
    }

    public function closeModals(): void
    {
        $this->showForm = false;
        $this->showDetail = false;
        $this->showTest = false;
        $this->editingId = null;
        $this->resetForm();
    }

    public function addVariableRow(): void
    {
        $this->variables[] = ['name' => '', 'label' => '', 'example' => ''];
    }

    public function removeVariableRow(int $index): void
    {
        unset($this->variables[$index]);
        $this->variables = array_values($this->variables);
    }

    public function save(): void
    {
        $this->validate($this->rules());

        $payload = [
            'title' => $this->title,
            'slug' => Str::slug($this->slug !== '' ? $this->slug : $this->title, '-'),
            'category' => $this->category,
            'event_key' => $this->event_key !== '' ? $this->event_key : null,
            'description' => $this->description !== '' ? $this->description : null,
            'smsir_template_id' => $this->smsir_template_id !== '' ? (int) $this->smsir_template_id : null,
            'sample_text' => $this->sample_text !== '' ? $this->sample_text : null,
            'delivery_mode' => $this->delivery_mode,
            'approval_status' => $this->approval_status,
            'is_active' => $this->is_active,
            'variables' => collect($this->variables)
                ->map(fn ($row) => [
                    'name' => strtoupper(trim((string) ($row['name'] ?? ''))),
                    'label' => trim((string) ($row['label'] ?? '')),
                    'example' => trim((string) ($row['example'] ?? '')),
                ])
                ->filter(fn ($row) => $row['name'] !== '')
                ->values()
                ->all(),
        ];

        if ($this->editingId) {
            $pattern = SmsPattern::query()->findOrFail($this->editingId);
            $pattern->update($payload);
            ActivityLogger::log('update', 'ویرایش پترن پیامک: '.$pattern->title, 'sms_patterns', $pattern);
            $this->flash('پترن با موفقیت بروزرسانی شد.');
        } else {
            $payload['is_system'] = false;
            $payload['is_default_for_event'] = filled($payload['event_key']);
            $pattern = SmsPattern::query()->create($payload);
            ActivityLogger::log('create', 'ایجاد پترن پیامک: '.$pattern->title, 'sms_patterns', $pattern);
            $this->flash('پترن جدید ایجاد شد.');
        }

        $this->closeModals();
    }

    public function toggleActive(int $id): void
    {
        $pattern = SmsPattern::query()->findOrFail($id);
        $pattern->update(['is_active' => ! $pattern->is_active]);
        ActivityLogger::log('update', ($pattern->is_active ? 'فعال‌سازی' : 'غیرفعال‌سازی').' پترن: '.$pattern->title, 'sms_patterns', $pattern);
        $this->flash($pattern->is_active ? 'پترن فعال شد.' : 'پترن غیرفعال شد.');
    }

    public function delete(int $id): void
    {
        $pattern = SmsPattern::query()->findOrFail($id);

        if ($pattern->is_system) {
            $this->flash('پترن‌های سیستمی قابل حذف نیستند؛ می‌توانید آن‌ها را غیرفعال کنید.', 'error');

            return;
        }

        if ($pattern->is_active && filled($pattern->event_key)) {
            $this->flash('ابتدا پترن رویداد فعال را غیرفعال کنید، سپس حذف نمایید.', 'error');

            return;
        }

        $title = $pattern->title;
        $pattern->delete();
        ActivityLogger::log('delete', 'حذف پترن پیامک: '.$title, 'sms_patterns');
        $this->flash('پترن حذف شد.');
        $this->closeModals();
    }

    public function sendTest(SmsPatternDispatcher $dispatcher): void
    {
        $this->validate([
            'test_mobile' => ['required', 'regex:/^09\d{9}$/'],
            'editingId' => ['required', 'integer'],
        ], [
            'test_mobile.required' => 'شماره موبایل الزامی است.',
            'test_mobile.regex' => 'فرمت موبایل معتبر نیست.',
        ]);

        if (! Auth::user()?->isAdmin()) {
            $this->flash('مجوز کافی ندارید.', 'error');

            return;
        }

        $rateKey = 'sms_pattern_test:'.Auth::id();
        $count = (int) Cache::get($rateKey, 0);
        if ($count >= 5) {
            $this->flash('حداکثر ۵ ارسال آزمایشی در ساعت مجاز است.', 'error');

            return;
        }

        $pattern = SmsPattern::query()->findOrFail($this->editingId);
        $vars = json_decode($this->test_vars_json, true);
        if (! is_array($vars)) {
            $this->flash('JSON متغیرها نامعتبر است.', 'error');

            return;
        }

        if (! $pattern->is_active) {
            $this->flash('برای ارسال آزمایشی ابتدا پترن را فعال کنید.', 'error');

            return;
        }

        if (! filled($pattern->event_key)) {
            $this->flash('پترن بدون event_key قابل ارسال آزمایشی از دیسپچر نیست.', 'error');

            return;
        }

        if (! SmsSettings::isEnabled()) {
            $this->flash('ارسال پیامک در تنظیمات سایت غیرفعال است.', 'error');

            return;
        }

        Cache::put($rateKey, $count + 1, now()->addHour());

        $result = $dispatcher->send((string) $pattern->event_key, $this->test_mobile, $vars);
        ActivityLogger::log('create', 'ارسال آزمایشی پترن: '.$pattern->title, 'sms_patterns', $pattern, [
            'mobile' => substr($this->test_mobile, 0, 4).'***',
            'success' => $result->success,
        ]);

        if ($result->success) {
            $this->flash('ارسال آزمایشی موفق بود.'.($result->messageId ? ' شناسه: '.$result->messageId : ''));
            $this->showTest = false;
        } else {
            $this->flash($result->message ?? 'ارسال آزمایشی ناموفق بود.', 'error');
        }
    }

    public function render()
    {
        $query = SmsPattern::query()->orderBy('category')->orderBy('title');

        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhere('event_key', 'like', $term)
                    ->orWhere('smsir_template_id', 'like', $term);
            });
        }
        if ($this->filterCategory !== '') {
            $query->where('category', $this->filterCategory);
        }
        if ($this->filterStatus === 'active') {
            $query->where('is_active', true);
        } elseif ($this->filterStatus === 'inactive') {
            $query->where('is_active', false);
        }
        if ($this->filterApproval !== '') {
            $query->where('approval_status', $this->filterApproval);
        }

        $stats = [
            'total' => SmsPattern::query()->count(),
            'active' => SmsPattern::query()->where('is_active', true)->count(),
            'inactive' => SmsPattern::query()->where('is_active', false)->count(),
            'needs_review' => SmsPattern::query()
                ->where(function ($q) {
                    $q->whereNull('smsir_template_id')
                        ->orWhere('approval_status', '!=', SmsPattern::APPROVAL_APPROVED);
                })
                ->count(),
        ];

        $detail = $this->editingId && $this->showDetail
            ? SmsPattern::query()->find($this->editingId)
            : null;

        return view('livewire.admin.settings.sms-pattern-manager', [
            'patterns' => $query->paginate(12),
            'categories' => SmsPatternCatalog::categories(),
            'stats' => $stats,
            'detail' => $detail,
            'wiredKeys' => SmsPatternCatalog::wiredEventKeys(),
        ])->layout('admin.layouts.master');
    }

    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => [
                'required',
                'string',
                'max:180',
                Rule::unique('sms_patterns', 'slug')->ignore($this->editingId),
            ],
            'category' => ['required', Rule::in(array_keys(SmsPatternCatalog::categories()))],
            'event_key' => [
                'nullable',
                'string',
                'max:120',
                Rule::unique('sms_patterns', 'event_key')->ignore($this->editingId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'smsir_template_id' => ['nullable', 'integer', 'min:1'],
            'sample_text' => ['nullable', 'string', 'max:2000'],
            'delivery_mode' => ['required', Rule::in([SmsPattern::MODE_VERIFY, SmsPattern::MODE_BULK])],
            'approval_status' => ['required', Rule::in([
                SmsPattern::APPROVAL_DRAFT,
                SmsPattern::APPROVAL_PENDING,
                SmsPattern::APPROVAL_APPROVED,
                SmsPattern::APPROVAL_REJECTED,
            ])],
            'is_active' => ['boolean'],
            'variables' => ['array'],
            'variables.*.name' => ['nullable', 'string', 'max:40'],
            'variables.*.label' => ['nullable', 'string', 'max:80'],
            'variables.*.example' => ['nullable', 'string', 'max:80'],
        ];
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->slug = '';
        $this->category = SmsPatternCatalog::CAT_AUTH;
        $this->event_key = '';
        $this->description = '';
        $this->smsir_template_id = '';
        $this->sample_text = '';
        $this->delivery_mode = SmsPattern::MODE_VERIFY;
        $this->approval_status = SmsPattern::APPROVAL_DRAFT;
        $this->is_active = false;
        $this->variables = [['name' => '', 'label' => '', 'example' => '']];
        $this->resetValidation();
    }

    private function flash(string $message, string $type = 'success'): void
    {
        $this->flashMessage = $message;
        $this->flashType = $type;
    }
}
