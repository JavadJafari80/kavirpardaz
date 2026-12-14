<?php

namespace Packages\Education\Services;

use Packages\Education\Models\Course;

class CourseStatsService
{
    public function refresh(Course $course): void
    {
        $course->load(['modules.chapters.videos']);
        $videos = $course->modules->flatMap(fn ($module) => $module->chapters->flatMap(fn ($chapter) => $chapter->videos));

        $course->forceFill([
            'module_count' => $course->modules->count(),
            'chapter_count' => $course->modules->sum(fn ($module) => $module->chapters->count()),
            'video_count' => $videos->count(),
            'duration_seconds' => (int) $videos->sum('duration_seconds'),
        ])->save();
    }
}
