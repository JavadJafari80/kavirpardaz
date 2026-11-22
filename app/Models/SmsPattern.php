<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SmsPattern extends Model
{
    public const APPROVAL_DRAFT = 'draft';

    public const APPROVAL_PENDING = 'pending_review';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_REJECTED = 'rejected';

    public const MODE_VERIFY = 'verify';

    public const MODE_BULK = 'bulk';

    protected $fillable = [
        'title',
        'slug',
        'category',
        'event_key',
        'description',
        'smsir_template_id',
        'sample_text',
        'variables',
        'delivery_mode',
        'approval_status',
        'is_active',
        'is_system',
        'is_default_for_event',
    ];

    protected $casts = [
        'variables' => 'array',
        'is_active' => 'boolean',
        'is_system' => 'boolean',
        'is_default_for_event' => 'boolean',
        'smsir_template_id' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForEvent(Builder $query, string $eventKey): Builder
    {
        return $query->where('event_key', $eventKey);
    }

    public function variableNames(): array
    {
        return collect($this->variables ?? [])
            ->map(fn ($row) => (string) ($row['name'] ?? ''))
            ->filter(fn (string $name) => $name !== '')
            ->values()
            ->all();
    }

    public function approvalLabel(): string
    {
        return match ($this->approval_status) {
            self::APPROVAL_APPROVED => 'تأییدشده در SMS.ir',
            self::APPROVAL_PENDING => 'در انتظار بررسی',
            self::APPROVAL_REJECTED => 'ردشده',
            default => 'پیش‌نویس / بدون کد',
        };
    }

    public function usesVerify(): bool
    {
        return $this->delivery_mode === self::MODE_VERIFY
            && filled($this->smsir_template_id)
            && $this->approval_status === self::APPROVAL_APPROVED;
    }

    public function isSendReady(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->delivery_mode === self::MODE_VERIFY) {
            return $this->usesVerify();
        }

        return $this->delivery_mode === self::MODE_BULK && filled($this->sample_text);
    }
}
