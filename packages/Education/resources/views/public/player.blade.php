<div>
    <link rel="stylesheet" href="{{ route('education.assets.css') }}">
    <div class="edu-wrap">
        <nav class="edu-crumbs" aria-label="مسیر">
            <a href="{{ route('education.videos.show', ['video' => $video->slug]) }}">{{ $video->title }}</a>
        </nav>
        <div class="edu-layout">
            <div>
                <div class="edu-player" wire:ignore>
                    @if ($embedUrl)
                        <iframe src="{{ $embedUrl }}" title="{{ $video->title }}" allow="autoplay; fullscreen; encrypted-media" allowfullscreen></iframe>
                    @elseif ($mediaUrl)
                        <video controls playsinline preload="metadata" @unless($canDownload) controlsList="nodownload" @endunless
                               data-start="{{ (int) $position }}"
                               x-data
                               x-init="if ($el.dataset.start) { $el.addEventListener('loadedmetadata', () => { if (Number($el.dataset.start) > 0) $el.currentTime = Number($el.dataset.start) }) }"
                               x-on:timeupdate.debounce.15000ms="$wire.saveProgress(Math.floor($event.target.currentTime))">
                            <source src="{{ $mediaUrl }}">
                        </video>
                    @else
                        <p class="edu-note">فایل پخش این ویدئو هنوز آماده نیست.</p>
                    @endif
                </div>
                <h1 class="edu-title">{{ $video->title }}</h1>
                <p class="edu-meta"><span class="edu-badge">{{ $sourceLabel }}</span></p>
                @if ($externalLimited)
                    <p class="edu-note">این ویدئو روی سرویس خارجی است. محدودیت دسترسی فقط تا قبل از نمایش لینک در سایت اعمال می‌شود و خود سرویس خارجی لزوماً لینک را خصوصی نمی‌کند.</p>
                @endif
                @if ($video->is_free)
                    @auth
                        @if ($canDownload && $downloadUrl)
                            <p><a class="edu-btn ghost" href="{{ $downloadUrl }}">دانلود</a></p>
                        @else
                            <p class="edu-note">دانلود این ویدئوی رایگان برای حساب شما فعال نیست.</p>
                        @endif
                    @endauth
                @endif
                @if ($video->attachments->isNotEmpty())
                    <h2>فایل‌های همراه</h2>
                    @foreach ($video->attachments as $attachment)
                        <div class="edu-lesson">
                            <span>{{ $attachment->title }}</span>
                            <a href="{{ URL::temporarySignedRoute('education.attachments.download', now()->addMinutes((int) config('education.video.signed_url_minutes', 20)), ['attachment' => $attachment->id]) }}">دریافت</a>
                        </div>
                    @endforeach
                @endif
            </div>
            <aside class="edu-panel">
                <h2>فهرست فصل</h2>
                @foreach ($siblings as $item)
                    <div class="edu-lesson">
                        <a href="{{ route('education.videos.watch', ['video' => $item->slug]) }}">{{ $item->title }}</a>
                    </div>
                @endforeach
            </aside>
        </div>
    </div>
</div>
