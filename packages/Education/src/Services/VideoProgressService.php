<?php

namespace Packages\Education\Services;

use App\Models\User;
use Packages\Education\Models\Video;
use Packages\Education\Models\VideoProgress;
use Packages\Education\Models\WatchHistory;

class VideoProgressService
{
    public function __construct(private EducationAccessService $access) {}

    public function save(User $user, Video $video, int $position): VideoProgress
    {
        if (! $this->access->canStream($user, $video) && ! $user->isAdmin()) {
            throw new \Packages\Education\Exceptions\EducationAccessDeniedException();
        }

        $position = max(0, $position);
        $duration = max(0, (int) $video->duration_seconds);
        if ($duration > 0) {
            $position = min($position, $duration);
        }
        $percent = $duration > 0 ? (int) min(100, round(($position / $duration) * 100)) : 0;

        $progress = VideoProgress::query()->updateOrCreate(
            ['user_id' => $user->id, 'video_id' => $video->id],
            [
                'position_seconds' => $position,
                'percent' => $percent,
                'completed_at' => $percent >= 90 ? now() : null,
            ]
        );

        $recent = WatchHistory::query()
            ->where('user_id', $user->id)
            ->where('video_id', $video->id)
            ->where('created_at', '>=', now()->subSeconds(30))
            ->exists();
        if (! $recent) {
            WatchHistory::query()->create([
                'user_id' => $user->id,
                'video_id' => $video->id,
                'position_seconds' => $position,
            ]);
        }

        return $progress;
    }
}
