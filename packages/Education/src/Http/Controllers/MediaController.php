<?php

namespace Packages\Education\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Packages\Education\Exceptions\EducationAccessDeniedException;
use Packages\Education\Models\AccessLog;
use Packages\Education\Models\Video;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\Video\VideoProviderManager;

class MediaController
{
    public function __invoke(Request $request, Video $video, EducationAccessService $access, VideoProviderManager $providers)
    {
        $user = $request->user();
        $allowed = ($user instanceof User && $user->isAdmin()) || $access->canStream($user, $video);
        $this->log($request, $video, 'stream', $allowed);
        if (! $allowed) {
            throw new EducationAccessDeniedException();
        }

        return $providers->stream($video);
    }

    private function log(Request $request, Video $video, string $action, bool $allowed): void
    {
        AccessLog::query()->create([
            'user_id' => $request->user()?->id,
            'video_id' => $video->id,
            'action' => $action,
            'ip' => $request->ip(),
            'allowed' => $allowed,
        ]);
    }
}
