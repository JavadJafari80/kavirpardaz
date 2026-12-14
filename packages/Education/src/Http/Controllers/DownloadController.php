<?php

namespace Packages\Education\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Packages\Education\Exceptions\EducationAccessDeniedException;
use Packages\Education\Models\AccessLog;
use Packages\Education\Models\Video;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\Video\VideoProviderManager;

class DownloadController
{
    public function __invoke(Request $request, Video $video, EducationAccessService $access, VideoProviderManager $providers)
    {
        $user = $request->user();
        $allowed = ($user instanceof User && $user->isAdmin()) || $access->canDownload($user, $video);
        AccessLog::query()->create([
            'user_id' => $user?->id,
            'video_id' => $video->id,
            'action' => 'download',
            'ip' => $request->ip(),
            'allowed' => $allowed,
        ]);
        if (! $allowed) {
            throw new EducationAccessDeniedException('مجوز دانلود این ویدئو را ندارید.');
        }

        return $providers->download($video);
    }
}
