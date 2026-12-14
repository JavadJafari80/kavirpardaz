<?php

namespace Packages\Education\Services;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Packages\Education\Models\Bundle;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Entitlement;
use Packages\Education\Models\EntitlementEvent;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Education\Support\EducationSource;
use Packages\Sales\Models\Order;

class EducationAccessService
{
    public function canStream(?User $user, Video $video): bool
    {
        $video->loadMissing('chapter.module.course');
        if (! $this->structureExists($video)) {
            return false;
        }
        if ($video->is_free && $video->isPubliclyListed()) {
            return true;
        }
        if (! $user) {
            return false;
        }

        return $this->grantForVideo($user, $video, true) !== null;
    }

    public function streamGrant(?User $user, Video $video): ?Entitlement
    {
        $video->loadMissing('chapter.module.course');
        if (! $user || ! $this->structureExists($video)) {
            return null;
        }

        return $this->grantForVideo($user, $video, true);
    }

    public function canDownload(?User $user, Video $video): bool
    {
        $video->loadMissing('chapter.module.course');
        if (! $video->allow_download || ! $this->structureExists($video) || ! $user) {
            return false;
        }
        if ($video->is_free && $video->isPubliclyListed()) {
            return true;
        }

        $grant = $this->grantForVideo($user, $video, false);

        return $grant !== null && $grant->can_download;
    }

    public function canAccessChapter(?User $user, Chapter $chapter): bool
    {
        if (! $user || ! $chapter->module) {
            return false;
        }

        return $this->hasActiveGrant($user, [
            ['chapter', (int) $chapter->id],
            ['module', (int) $chapter->module_id],
            ['course', (int) $chapter->module->course_id],
        ], (int) $chapter->module_id);
    }

    public function canAccessModule(?User $user, Module $module): bool
    {
        if (! $user) {
            return false;
        }

        return $this->hasActiveGrant($user, [
            ['module', (int) $module->id],
            ['course', (int) $module->course_id],
        ], (int) $module->id);
    }

    public function canAccessCourse(?User $user, Course $course): bool
    {
        if (! $user) {
            return false;
        }
        if ($this->hasActiveGrant($user, [['course', (int) $course->id]], 0)) {
            return true;
        }

        $modules = $course->modules()->where('is_published', true)->get();
        if ($modules->isEmpty()) {
            return false;
        }

        foreach ($modules as $module) {
            if (! $this->canAccessModule($user, $module)) {
                return false;
            }
        }

        return true;
    }

    public function canAccessBundle(?User $user, Bundle $bundle): bool
    {
        if (! $user) {
            return false;
        }

        return Entitlement::query()
            ->active()
            ->where('user_id', $user->id)
            ->where('subject_type', 'bundle')
            ->where('subject_id', $bundle->id)
            ->where('can_stream', true)
            ->exists();
    }

    public function ownsTarget(?User $user, string $type, int $id): bool
    {
        if (! $user) {
            return false;
        }

        return match ($type) {
            'video' => ($video = Video::query()->find($id)) ? $this->canStream($user, $video) && ! $video->is_free : false,
            'chapter' => ($chapter = Chapter::query()->with('module')->find($id)) ? $this->canAccessChapter($user, $chapter) : false,
            'module' => ($module = Module::query()->find($id)) ? $this->canAccessModule($user, $module) : false,
            'course' => ($course = Course::query()->find($id)) ? $this->canAccessCourse($user, $course) : false,
            'bundle' => ($bundle = Bundle::query()->find($id)) ? $this->canAccessBundle($user, $bundle) : false,
            default => false,
        };
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function grant(
        User $user,
        string $subjectType,
        int $subjectId,
        string $source,
        ?int $orderId,
        bool $canStream,
        bool $canDownload,
        ?\DateTimeInterface $startsAt = null,
        ?\DateTimeInterface $endsAt = null,
        ?int $actorId = null,
        ?string $reason = null,
        array $metadata = [],
        bool $reactivate = false,
    ): Entitlement {
        $key = $this->sourceKey($user->id, $subjectType, $subjectId, $source, $orderId);

        return DB::transaction(function () use ($user, $subjectType, $subjectId, $source, $orderId, $canStream, $canDownload, $startsAt, $endsAt, $actorId, $reason, $metadata, $reactivate, $key) {
            $existing = Entitlement::query()->where('source_key', $key)->lockForUpdate()->first();
            if ($existing) {
                if ($existing->revoked_at && $reactivate) {
                    $existing->update([
                        'revoked_at' => null,
                        'revoke_reason' => null,
                        'can_stream' => $canStream,
                        'can_download' => $canDownload,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'notes' => $reason,
                        'metadata' => $metadata ?: $existing->metadata,
                        'granted_by' => $actorId,
                    ]);
                    $this->event($existing, $user, $actorId, 'reactivated', $source, $orderId, $reason);
                }

                return $existing;
            }

            try {
                $entitlement = Entitlement::query()->create([
                    'user_id' => $user->id,
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'source' => $source,
                    'source_order_id' => $orderId,
                    'source_key' => $key,
                    'can_stream' => $canStream,
                    'can_download' => $canDownload,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'granted_by' => $actorId,
                    'notes' => $reason,
                    'metadata' => $metadata ?: null,
                ]);
            } catch (QueryException $exception) {
                $found = Entitlement::query()->where('source_key', $key)->first();
                if ($found) {
                    return $found;
                }
                throw $exception;
            }

            $this->event($entitlement, $user, $actorId, 'granted', $source, $orderId, $reason);
            DB::afterCommit(fn () => \Packages\Education\Events\EducationAccessGranted::dispatch($entitlement));

            return $entitlement;
        });
    }

    public function revoke(Entitlement $entitlement, ?User $actor, string $reason): Entitlement
    {
        if ($entitlement->revoked_at) {
            return $entitlement;
        }

        $entitlement->update([
            'revoked_at' => now(),
            'revoke_reason' => $reason,
        ]);
        $this->event($entitlement, $entitlement->user, $actor?->id, 'revoked', $entitlement->source, $entitlement->source_order_id, $reason);

        return $entitlement->fresh();
    }

    public function revokeOrder(Order $order, string $reason): void
    {
        Entitlement::query()
            ->where('source_order_id', $order->id)
            ->whereNull('revoked_at')
            ->get()
            ->each(fn (Entitlement $entitlement) => $this->revoke($entitlement, null, $reason));
    }

    public function sourceLabel(?Entitlement $entitlement, Video $video): string
    {
        if ($video->is_free && $video->isPubliclyListed()) {
            return 'رایگان';
        }
        if (! $entitlement) {
            return 'بدون دسترسی';
        }

        return $entitlement->sourceLabel();
    }

    private function structureExists(Video $video): bool
    {
        return $video->chapter
            && ! $video->chapter->trashed()
            && $video->chapter->module
            && ! $video->chapter->module->trashed()
            && $video->chapter->module->course
            && ! $video->chapter->module->course->trashed()
            && ! $video->trashed();
    }

    private function grantForVideo(User $user, Video $video, bool $stream): ?Entitlement
    {
        $moduleId = (int) $video->chapter->module_id;
        $subjects = [
            ['video', (int) $video->id],
            ['chapter', (int) $video->chapter_id],
            ['module', $moduleId],
            ['course', (int) $video->chapter->module->course_id],
        ];

        $grants = $this->candidateGrants($user, $subjects, $moduleId);
        foreach ($grants as $grant) {
            if ($stream && $grant->can_stream) {
                return $grant;
            }
            if (! $stream && $grant->can_download) {
                return $grant;
            }
        }

        return null;
    }

    /**
     * @param  list<array{0: string, 1: int}>  $subjects
     */
    private function hasActiveGrant(User $user, array $subjects, int $moduleId): bool
    {
        foreach ($this->candidateGrants($user, $subjects, $moduleId) as $grant) {
            if ($grant->can_stream) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array{0: string, 1: int}>  $subjects
     * @return \Illuminate\Support\Collection<int, Entitlement>
     */
    private function candidateGrants(User $user, array $subjects, int $moduleId)
    {
        app(SoftwarePurchaseIntegrationService::class)->syncForUser($user);

        $grants = Entitlement::query()
            ->active()
            ->where('user_id', $user->id)
            ->where(function ($query) use ($subjects) {
                foreach ($subjects as [$type, $id]) {
                    $query->orWhere(function ($query) use ($type, $id) {
                        $query->where('subject_type', $type)->where('subject_id', $id);
                    });
                }
                $query->orWhere('subject_type', 'bundle');
            })
            ->get();

        return $grants->filter(function (Entitlement $grant) use ($moduleId) {
            if ($grant->subject_type !== 'bundle') {
                return true;
            }
            if ($moduleId <= 0) {
                return false;
            }
            $ids = array_map('intval', (array) ($grant->metadata['module_ids'] ?? []));
            if ($ids !== []) {
                return in_array($moduleId, $ids, true);
            }

            return Bundle::query()
                ->whereKey($grant->subject_id)
                ->whereHas('modules', fn ($query) => $query->where('edu_modules.id', $moduleId))
                ->exists();
        })->values();
    }

    private function sourceKey(int $userId, string $type, int $id, string $source, ?int $orderId): string
    {
        return $userId.':'.$type.':'.$id.':'.$source.':'.($orderId ?? 0);
    }

    private function event(Entitlement $entitlement, ?User $user, ?int $actorId, string $action, ?string $source, ?int $orderId, ?string $reason): void
    {
        EntitlementEvent::query()->create([
            'entitlement_id' => $entitlement->id,
            'user_id' => $user?->id ?? $entitlement->user_id,
            'actor_id' => $actorId,
            'action' => $action,
            'source' => $source,
            'source_order_id' => $orderId,
            'reason' => $reason,
            'context' => [
                'subject_type' => $entitlement->subject_type,
                'subject_id' => $entitlement->subject_id,
            ],
        ]);
    }
}
