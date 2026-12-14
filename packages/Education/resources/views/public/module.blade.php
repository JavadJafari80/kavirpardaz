<div>
    <link rel="stylesheet" href="{{ route('education.assets.css') }}">
    <div class="edu-wrap">
        <nav class="edu-crumbs" aria-label="مسیر">
            <a href="{{ route('education.index') }}">آموزش‌های ویدیویی</a>
            <span>/</span>
            <a href="{{ route('education.courses.show', ['course' => $course->slug]) }}">{{ $course->title }}</a>
            <span>/</span>
            <span>{{ $module->title }}</span>
        </nav>
        <div class="edu-layout">
            <div>
                <h1 class="edu-title">{{ $module->title }}</h1>
                <div class="edu-lead">{!! nl2br(e($module->description)) !!}</div>
                @foreach ($module->chapters as $chapter)
                    <section class="edu-panel" style="margin-bottom:12px">
                        <div class="edu-row" style="justify-content:space-between">
                            <h2 style="margin:0">{{ $chapter->title }}</h2>
                            @if ($prices->purchasable($chapter))
                                <button type="button" class="edu-btn ghost" wire:click="buy('chapter', {{ $chapter->id }})">خرید فصل {{ education_money($chapter) }}</button>
                            @endif
                        </div>
                        @foreach ($chapter->videos as $video)
                            @php
                                $grant = $user ? $access->streamGrant($user, $video) : null;
                                $open = $video->is_free || $grant || ($user && $user->isAdmin());
                            @endphp
                            <div class="edu-lesson">
                                <span>
                                    <a href="{{ route('education.videos.show', ['video' => $video->slug]) }}">{{ $video->title }}</a>
                                    <small class="edu-meta">{{ $video->durationLabel() }}</small>
                                </span>
                                @if ($video->is_free)
                                    <span class="edu-badge">رایگان</span>
                                @elseif ($grant)
                                    <span class="edu-badge">{{ $grant->sourceLabel() }}</span>
                                @elseif ($open)
                                    <a class="edu-badge" href="{{ route('education.videos.watch', ['video' => $video->slug]) }}">مشاهده</a>
                                @else
                                    <button type="button" class="edu-btn ghost" wire:click="buy('video', {{ $video->id }})">{{ education_money($video) }}</button>
                                @endif
                            </div>
                        @endforeach
                    </section>
                @endforeach
            </div>
            <aside class="edu-panel">
                @if ($module->imageUrl())
                    <img src="{{ $module->imageUrl() }}" alt="{{ $module->title }}">
                @endif
                <p class="edu-price">{{ $module->is_free ? 'رایگان' : education_money($module) }}</p>
                @if ($owned)
                    <p class="edu-note">به این ماژول دسترسی دارید.</p>
                @elseif ($purchasable)
                    <button type="button" class="edu-btn" wire:click="buy('module', {{ $module->id }})">خرید ماژول</button>
                @endif
            </aside>
        </div>
    </div>
</div>
