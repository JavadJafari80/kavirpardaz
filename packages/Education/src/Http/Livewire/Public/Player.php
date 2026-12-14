<?php

namespace Packages\Education\Http\Livewire\Public;

use Illuminate\Support\Facades\URL;
use Livewire\Component;
use Packages\Education\Models\Video;
use Packages\Education\Models\VideoProgress;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\Video\VideoProviderManager;
use Packages\Education\Services\VideoProgressService;

class Player extends Component
{
    public Video $video;

    public function mount(Video $video): void
    {
        $video->load('chapter.module.course', 'attachments');
        $user = auth()->user();
        $allowed = ($user && $user->isAdmin()) || app(EducationAccessService::class)->canStream($user, $video);
        if (! $allowed) {
            $this->redirect(route('education.videos.show', ['video' => $video->slug]), navigate: false);

            return;
        }
        $this->video = $video;
    }

    public function saveProgress(int $seconds, VideoProgressService $progress): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }
        $progress->save($user, $this->video, $seconds);
    }

    public function render(EducationAccessService $access, VideoProviderManager $providers)
    {
        $user = auth()->user();
        $canDownload = $this->video->is_free
            && $user
            && ($user->isAdmin() || $access->canDownload($user, $this->video));
        $minutes = max(1, (int) config('education.video.signed_url_minutes', 20));
        $mediaUrl = null;
        $embedUrl = null;
        if ($this->video->provider === 'external') {
            $ticket = $providers->ticket($this->video);
            if ($ticket->mode === 'embed') {
                $embedUrl = $ticket->url;
            } else {
                $mediaUrl = $ticket->url;
            }
        } elseif ($this->video->currentFile()) {
            $mediaUrl = URL::temporarySignedRoute('education.media', now()->addMinutes($minutes), ['video' => $this->video->id]);
        }
        $position = 0;
        if ($user) {
            $position = (int) (VideoProgress::query()->where('user_id', $user->id)->where('video_id', $this->video->id)->value('position_seconds') ?: 0);
        }
        $siblings = $this->video->chapter
            ? $this->video->chapter->videos()->where('is_published', true)->get()
            : collect();

        return view('education::public.player', [
            'mediaUrl' => $mediaUrl,
            'embedUrl' => $embedUrl,
            'embedMode' => $this->video->playback_type,
            'canDownload' => $canDownload,
            'downloadUrl' => $canDownload
                ? URL::temporarySignedRoute('education.download', now()->addMinutes($minutes), ['video' => $this->video->id])
                : null,
            'position' => $position,
            'siblings' => $siblings,
            'sourceLabel' => $access->sourceLabel($access->streamGrant($user, $this->video), $this->video),
            'externalLimited' => $this->video->provider === 'external' && ! config('education.video.external_is_access_controlled'),
        ])->layout('layouts.public', [
            'metaTitle' => $this->video->title,
            'metaDescription' => 'پخش آموزش',
            'robots' => 'noindex, nofollow',
        ]);
    }
}
