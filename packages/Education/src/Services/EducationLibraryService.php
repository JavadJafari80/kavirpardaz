<?php

namespace Packages\Education\Services;

use App\Models\User;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Entitlement;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Education\Models\VideoProgress;

class EducationLibraryService
{
    public function payload(User $user): array
    {
        app(SoftwarePurchaseIntegrationService::class)->syncForUser($user);

        $grants = Entitlement::query()->active()->where('user_id', $user->id)->latest('id')->get();
        $grants->each(function (Entitlement $grant) {
            $grant->setAttribute('subject_label', $this->subjectLabel($grant));
        });
        $access = app(EducationAccessService::class);
        $courseIds = $grants->where('subject_type', 'course')->pluck('subject_id')->all();
        $moduleIds = $grants->where('subject_type', 'module')->pluck('subject_id')->all();
        $chapterIds = $grants->where('subject_type', 'chapter')->pluck('subject_id')->all();
        $videoIds = $grants->where('subject_type', 'video')->pluck('subject_id')->all();

        $modules = Module::query()->whereIn('id', $moduleIds)->get();
        $courseIds = array_values(array_unique(array_merge($courseIds, $modules->pluck('course_id')->all())));
        $chapters = Chapter::query()->with('module')->whereIn('id', $chapterIds)->get();
        $courseIds = array_values(array_unique(array_merge($courseIds, $chapters->map(fn ($chapter) => $chapter->module?->course_id)->filter()->all())));

        return [
            'grants' => $grants,
            'courses' => Course::query()->whereIn('id', $courseIds)->orderBy('title')->get(),
            'modules' => $this->accessibleModules($user, $grants, $access),
            'videos' => Video::query()->with('chapter.module.course')->whereIn('id', $videoIds)->orderBy('title')->get(),
            'continue' => VideoProgress::query()
                ->with('video.chapter.module.course')
                ->where('user_id', $user->id)
                ->whereNull('completed_at')
                ->latest('updated_at')
                ->limit(12)
                ->get(),
            'history' => VideoProgress::query()
                ->with('video')
                ->where('user_id', $user->id)
                ->latest('updated_at')
                ->limit(20)
                ->get(),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Entitlement>  $grants
     */
    private function accessibleModules(User $user, $grants, EducationAccessService $access)
    {
        $ids = collect($grants->where('subject_type', 'module')->pluck('subject_id'));
        $courseIds = $grants->where('subject_type', 'course')->pluck('subject_id');
        if ($courseIds->isNotEmpty()) {
            $ids = $ids->merge(
                Module::query()->whereIn('course_id', $courseIds)->where('is_published', true)->pluck('id')
            );
        }
        $chapterIds = $grants->where('subject_type', 'chapter')->pluck('subject_id');
        if ($chapterIds->isNotEmpty()) {
            $ids = $ids->merge(Chapter::query()->whereIn('id', $chapterIds)->pluck('module_id'));
        }
        foreach ($grants->where('subject_type', 'bundle') as $grant) {
            $ids = $ids->merge((array) ($grant->metadata['module_ids'] ?? []));
        }

        $unique = $ids->filter()->unique()->values();
        if ($unique->isEmpty()) {
            return collect();
        }

        $direct = $grants->where('subject_type', 'module')->pluck('subject_id')->map(fn ($id) => (int) $id)->all();

        return Module::query()
            ->with(['course', 'chapters.videos'])
            ->whereIn('id', $unique->all())
            ->where(function ($query) use ($direct) {
                $query->where('is_published', true);
                if ($direct !== []) {
                    $query->orWhereIn('id', $direct);
                }
            })
            ->orderBy('title')
            ->get()
            ->filter(fn (Module $module) => $module->course && $access->canAccessModule($user, $module))
            ->values();
    }

    private function subjectLabel(Entitlement $grant): string
    {
        $id = (int) $grant->subject_id;

        return match ($grant->subject_type) {
            'course' => Course::query()->find($id)?->title ?: 'دوره',
            'module' => Module::query()->find($id)?->title ?: 'ماژول',
            'chapter' => Chapter::query()->find($id)?->title ?: 'فصل',
            'video' => Video::query()->find($id)?->title ?: 'ویدیو',
            'bundle' => 'بسته آموزشی',
            default => 'آموزش',
        };
    }
}
