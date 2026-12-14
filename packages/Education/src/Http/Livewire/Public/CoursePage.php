<?php

namespace Packages\Education\Http\Livewire\Public;

use Illuminate\Support\Facades\URL;
use Livewire\Component;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Entitlement;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\EducationCheckoutService;
use Packages\Education\Services\EducationCourseBundleService;
use Packages\Education\Services\EducationPriceService;
use Packages\Education\Services\Video\VideoProviderManager;

class CoursePage extends Component
{
    public Course $course;

    public function mount(Course $course, EducationCheckoutService $checkout): mixed
    {
        abort_unless($course->isPubliclyListed(), 404);
        $this->course = $course;

        $buyId = (int) request()->query('buy_module');
        if ($buyId > 0 && auth()->check()) {
            $module = $this->publishedModules()->firstWhere('id', $buyId);
            if ($module) {
                return $checkout->start(auth()->user(), 'module', (int) $module->id);
            }
        }

        if (request()->boolean('buy_course') && auth()->check()) {
            return $checkout->startCourseBundle(auth()->user(), $course);
        }

        return null;
    }

    public function buyCourse(int $courseId, EducationCheckoutService $checkout)
    {
        $course = $courseId === (int) $this->course->id
            ? $this->course
            : Course::query()->where('is_published', true)->find($courseId);
        abort_unless($course, 404);

        if (! auth()->check()) {
            session()->put('url.intended', route('education.courses.show', [
                'course' => $course->slug,
            ]).'?buy_course=1');

            return redirect()->route('login');
        }

        return $checkout->startCourseBundle(auth()->user(), $course);
    }

    public function buyModule(int $moduleId, EducationCheckoutService $checkout)
    {
        $module = $this->publishedModules()->firstWhere('id', $moduleId);
        abort_unless($module, 404);

        if (! auth()->check()) {
            session()->put('url.intended', route('education.courses.show', [
                'course' => $this->course->slug,
            ]).'?buy_module='.$module->id);

            return redirect()->route('login');
        }

        return $checkout->start(auth()->user(), 'module', (int) $module->id);
    }

    public function render(EducationPriceService $prices, EducationAccessService $access, VideoProviderManager $providers)
    {
        $this->course->load([
            'category',
            'introVideo.chapter.module.course',
            'introVideo.attachments',
            'introVideo.files',
            'modules.chapters.videos.attachments',
        ]);

        $user = auth()->user();
        $intro = $this->playableIntro($access);
        $minutes = max(1, (int) config('education.video.signed_url_minutes', 20));
        $modules = $this->visibleModules($user, $access)->map(function (Module $module) use ($user, $access, $prices, $minutes) {
            $open = $user && $access->canAccessModule($user, $module);

            return [
                'model' => $module,
                'open' => $open,
                'purchasable' => $prices->purchasable($module),
                'priceLabel' => $this->priceLabel($module, $prices),
                'chapters' => $this->chaptersFor($module, $open, $access, $minutes),
                'videoCount' => $module->chapters
                    ->where('is_published', true)
                    ->sum(fn ($chapter) => $chapter->videos->where('is_published', true)->reject(fn (Video $video) => $this->isIntro($video))->count()),
                'notice' => $user && ! $open ? $this->lockNotice($user, $module) : null,
            ];
        });

        return view('education::public.course', [
            'modules' => $modules,
            'moduleCount' => $modules->count(),
            'bundleQuote' => app(EducationCourseBundleService::class)->quote($this->course, $user),
            'intro' => $intro,
            'introMediaUrl' => $intro && $intro->provider === 'external' && $intro->playback_type !== 'embed'
                ? $providers->ticket($intro)->url
                : ($intro && $intro->provider !== 'external' && $intro->currentFile()
                    ? URL::temporarySignedRoute('education.media', now()->addMinutes($minutes), ['video' => $intro->id])
                    : null),
            'introEmbedUrl' => $intro && $intro->provider === 'external' && $intro->playback_type === 'embed'
                ? $providers->ticket($intro)->url
                : null,
            'openModuleId' => (int) request()->query('open'),
            'related' => Course::query()
                ->where('is_published', true)
                ->where('id', '!=', $this->course->id)
                ->when($this->course->category_id, fn ($query) => $query->where('category_id', $this->course->category_id))
                ->with('modules')
                ->limit(3)
                ->get(),
        ])->layout('layouts.public', [
            'metaTitle' => $this->course->seo_title ?: $this->course->title,
            'metaDescription' => $this->course->seo_description ?: ($this->course->excerpt ?: $this->course->title),
            'canonicalUrl' => route('education.courses.show', ['course' => $this->course->slug]),
            'ogImage' => $this->course->coverUrl(),
            'ogType' => 'website',
        ]);
    }

    private function publishedModules()
    {
        return $this->course->modules->where('is_published', true)->values();
    }

    private function visibleModules($user, EducationAccessService $access)
    {
        return $this->course->modules
            ->filter(function (Module $module) use ($user, $access) {
                if ($module->is_published) {
                    return true;
                }

                return $user && $access->canAccessModule($user, $module);
            })
            ->sortBy('sort_order')
            ->values();
    }

    private function playableIntro(EducationAccessService $access): ?Video
    {
        $intro = $this->course->introVideo;
        if (! $intro || ! $intro->is_free || ! $access->canStream(auth()->user(), $intro)) {
            return null;
        }

        return $intro;
    }

    private function isIntro(Video $video): bool
    {
        return (int) $this->course->intro_video_id === (int) $video->id;
    }

    private function priceLabel(Module $module, EducationPriceService $prices): string
    {
        if ($module->is_free) {
            return 'رایگان';
        }
        if ($module->price_on_request) {
            return 'استعلام قیمت';
        }

        return education_money($prices->current($module));
    }

    private function lockNotice($user, Module $module): ?string
    {
        $grant = Entitlement::query()
            ->where('user_id', $user->id)
            ->where('subject_type', 'module')
            ->where('subject_id', $module->id)
            ->latest('id')
            ->first();
        if (! $grant) {
            return null;
        }
        if ($grant->revoked_at) {
            return $grant->revoke_reason ?: 'دسترسی این آموزش لغو شده است.';
        }
        if ($grant->ends_at && $grant->ends_at->isPast()) {
            return 'مجوز این آموزش منقضی شده است.';
        }

        return null;
    }

    /**
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function chaptersFor(Module $module, bool $open, EducationAccessService $access, int $minutes)
    {
        $user = auth()->user();

        return $module->chapters
            ->where('is_published', true)
            ->map(function ($chapter) use ($open, $access, $minutes, $user) {
                $videos = $chapter->videos
                    ->where('is_published', true)
                    ->reject(fn (Video $video) => $this->isIntro($video))
                    ->map(function (Video $video) use ($open, $access, $minutes, $user) {
                        $canWatch = $open || ($video->is_free && $video->isPubliclyListed());
                        $canDownload = $canWatch && $video->is_free && $user && $access->canDownload($user, $video);

                        return [
                            'title' => $video->title,
                            'description' => $video->description,
                            'watchUrl' => $canWatch ? route('education.videos.watch', ['video' => $video->slug]) : null,
                            'downloadUrl' => $canDownload
                                ? URL::temporarySignedRoute('education.download', now()->addMinutes($minutes), ['video' => $video->id])
                                : null,
                            'attachments' => $open ? $video->attachments->map(fn ($attachment) => [
                                'title' => $attachment->title,
                                'url' => URL::temporarySignedRoute('education.attachments.download', now()->addMinutes($minutes), ['attachment' => $attachment->id]),
                            ])->all() : [],
                        ];
                    })
                    ->values();

                $bucket = $chapter->description === Chapter::MODULE_VIDEOS;

                return [
                    'title' => $bucket ? null : $chapter->title,
                    'description' => $bucket ? null : $chapter->description,
                    'videos' => $videos,
                ];
            })
            ->values();
    }
}
