<?php

namespace Packages\Education\Http\Livewire\Public;

use Livewire\Component;
use Packages\Education\Models\Video;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\EducationCheckoutService;
use Packages\Education\Services\EducationPriceService;

class VideoPage extends Component
{
    public Video $video;

    public function mount(Video $video): void
    {
        $video->load('chapter.module.course');
        $user = auth()->user();
        $allowed = $video->isPubliclyListed() || ($user && app(EducationAccessService::class)->canStream($user, $video));
        abort_unless($allowed, 404);
        $this->video = $video;
    }

    public function buy(EducationCheckoutService $checkout)
    {
        if (! auth()->check()) {
            return redirect()->guest(route('login'));
        }

        return $checkout->start(auth()->user(), 'video', (int) $this->video->id);
    }

    public function render(EducationPriceService $prices, EducationAccessService $access)
    {
        $user = auth()->user();
        $grant = $access->streamGrant($user, $this->video);
        $related = Video::query()
            ->where('chapter_id', $this->video->chapter_id)
            ->where('id', '!=', $this->video->id)
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        return view('education::public.video', [
            'priceLabel' => $prices->current($this->video),
            'purchasable' => $prices->purchasable($this->video),
            'canStream' => $access->canStream($user, $this->video) || $user?->isAdmin(),
            'sourceLabel' => $access->sourceLabel($grant, $this->video),
            'related' => $related,
            'hasGrant' => $grant !== null,
        ])->layout('layouts.public', [
            'metaTitle' => $this->video->seo_title ?: $this->video->title,
            'metaDescription' => $this->video->seo_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $this->video->description), 160),
            'canonicalUrl' => route('education.videos.show', ['video' => $this->video->slug]),
            'ogImage' => $this->video->coverUrl(),
            'ogType' => 'video.other',
        ]);
    }
}
