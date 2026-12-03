<?php

namespace Packages\Consultation\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationMeetingType extends Model
{
    public const KEY_PHONE = 'phone';

    public const KEY_ONLINE = 'online';

    public const KEY_IN_PERSON = 'in_person';

    protected $fillable = [
        'key',
        'title',
        'description',
        'settings',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * تنظیمات اختصاصی نوع برگزاری با مقدار پیش‌فرض امن
     */
    public function setting(string $key, $default = null)
    {
        return data_get($this->settings ?? [], $key, $default);
    }

    /**
     * مدت‌های مجاز این نوع (خالی = همه مدت‌های فعال)
     */
    public function allowedDurationIds(): array
    {
        $ids = $this->setting('allowed_duration_ids', []);

        return is_array($ids) ? array_map('intval', $ids) : [];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
