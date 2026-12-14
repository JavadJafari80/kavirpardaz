<div>
    <link rel="stylesheet" href="{{ route('education.assets.css') }}">
    <div class="edu-wrap">
        <nav class="edu-crumbs" aria-label="مسیر">
            <a href="{{ route('education.index') }}">آموزش‌های ویدیویی</a>
            <span>/</span>
            @if ($video->chapter?->module?->course)
                <a href="{{ route('education.courses.show', ['course' => $video->chapter->module->course->slug]) }}">{{ $video->chapter->module->course->title }}</a>
                <span>/</span>
            @endif
            <span>{{ $video->title }}</span>
        </nav>
        <div class="edu-layout">
            <article>
                @if ($video->coverUrl())
                    <img src="{{ $video->coverUrl() }}" alt="{{ $video->title }}" style="border-radius:16px">
                @endif
                <h1 class="edu-title">{{ $video->title }}</h1>
                <p class="edu-meta"><span>{{ $video->durationLabel() }}</span><span class="edu-badge">{{ $sourceLabel }}</span></p>
                <div class="edu-lead">{!! nl2br(e($video->description)) !!}</div>
                @if ($related->isNotEmpty())
                    <h2>ویدئوهای مرتبط</h2>
                    @foreach ($related as $item)
                        <div class="edu-lesson">
                            <a href="{{ route('education.videos.show', ['video' => $item->slug]) }}">{{ $item->title }}</a>
                        </div>
                    @endforeach
                @endif
            </article>
            <aside class="edu-panel">
                <p class="edu-price">{{ $video->is_free ? 'رایگان' : ($video->price_on_request ? 'استعلام قیمت' : education_money($video)) }}</p>
                @if ($canStream)
                    <a class="edu-btn" href="{{ route('education.videos.watch', ['video' => $video->slug]) }}">مشاهده ویدئو</a>
                @elseif ($purchasable)
                    <button type="button" class="edu-btn" wire:click="buy">خرید این ویدئو</button>
                @elseif ($video->price_on_request)
                    <a class="edu-btn ghost" href="{{ route('consultation.booking') }}">درخواست مشاوره</a>
                @else
                    <p class="edu-note">این ویدئو الان قابل خرید نیست.</p>
                @endif
            </aside>
        </div>
        @php
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'VideoObject',
                'name' => $video->title,
                'description' => $video->seo_description ?: strip_tags((string) $video->description) ?: $video->title,
                'uploadDate' => optional($video->created_at)->toAtomString(),
            ];
            if ($video->coverUrl()) {
                $schema['thumbnailUrl'] = $video->coverUrl();
            }
            if ((int) $video->duration_seconds > 0) {
                $schema['duration'] = 'PT'.(int) $video->duration_seconds.'S';
            }
        @endphp
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
    </div>
</div>
