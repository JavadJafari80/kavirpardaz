<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Services\Security\SensitiveIdentity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function log(
        string $action,
        string $description,
        ?string $module = null,
        ?Model $subject = null,
        array $properties = []
    ): void {
        try {
            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'module' => $module,
                'description' => $description,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'subject_type' => $subject ? $subject->getMorphClass() : null,
                'subject_id' => $subject?->getKey(),
                'properties' => $properties
                    ? SensitiveIdentity::scrubLogProperties($properties)
                    : null,
            ]);
        } catch (\Throwable) {
            // جدول لاگ هنوز migrate نشده یا خطای ثانویه — نباید جریان اصلی را متوقف کند
        }
    }
}
