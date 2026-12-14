<?php

namespace Packages\Education\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Packages\Education\Exceptions\EducationAccessDeniedException;
use Packages\Education\Models\VideoAttachment;
use Packages\Education\Services\EducationAccessService;

class AttachmentController
{
    public function __invoke(Request $request, VideoAttachment $attachment, EducationAccessService $access)
    {
        $video = $attachment->video;
        $user = $request->user();
        $allowed = $video && (($user instanceof User && $user->isAdmin()) || $access->canStream($user, $video));
        if (! $allowed) {
            throw new EducationAccessDeniedException('مجوز دریافت این فایل را ندارید.');
        }

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name ?: $attachment->title, [
            'Content-Type' => $attachment->mime,
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
