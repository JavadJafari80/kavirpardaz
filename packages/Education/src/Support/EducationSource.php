<?php

namespace Packages\Education\Support;

final class EducationSource
{
    public const VIDEO_PURCHASE = 'video_purchase';

    public const CHAPTER_PURCHASE = 'chapter_purchase';

    public const MODULE_PURCHASE = 'module_purchase';

    public const COURSE_PURCHASE = 'course_purchase';

    public const COURSE_BUNDLE = 'course_bundle';

    public const BUNDLE_PURCHASE = 'bundle_purchase';

    public const SOFTWARE_PURCHASE = 'software_purchase';

    public const ADMIN_GRANT = 'admin_grant';

    public const LABELS = [
        self::VIDEO_PURCHASE => 'خرید مستقیم ویدئو',
        self::CHAPTER_PURCHASE => 'خرید فصل',
        self::MODULE_PURCHASE => 'خرید ماژول آموزشی',
        self::COURSE_PURCHASE => 'خرید دوره',
        self::COURSE_BUNDLE => 'خرید یکجای دوره',
        self::BUNDLE_PURCHASE => 'خرید مجموعه',
        self::SOFTWARE_PURCHASE => 'خرید نرم‌افزار',
        self::ADMIN_GRANT => 'دسترسی دستی مدیر',
    ];

    public static function label(string $source): string
    {
        return self::LABELS[$source] ?? $source;
    }

    public static function forTarget(string $type): string
    {
        return match ($type) {
            'video' => self::VIDEO_PURCHASE,
            'chapter' => self::CHAPTER_PURCHASE,
            'module' => self::MODULE_PURCHASE,
            'course' => self::COURSE_PURCHASE,
            'bundle' => self::BUNDLE_PURCHASE,
            default => throw new \InvalidArgumentException('نوع آموزش نامعتبر است.'),
        };
    }
}
