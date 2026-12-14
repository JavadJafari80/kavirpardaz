<div>
    @php
        $heads = [
            'home' => ['آموزش‌های من', 'دوره‌ها و ماژول‌هایی که با خرید نرم‌افزار یا خرید آموزش برای شما باز شده است'],
            'courses' => ['دوره‌های من', 'دوره‌ها و ماژول‌هایی که دسترسی آن‌ها فعال است'],
            'videos' => ['ویدئوهای من', 'ویدئوهایی که جداگانه خریده‌اید'],
            'progress' => ['ادامه تماشا', 'ویدئوهایی که هنوز تمام نشده‌اند'],
        ];
        [$pageTitle, $pageSubtitle] = $heads[$tab] ?? $heads['home'];
        $tabs = [
            'home' => ['نمای کلی', route('education.account')],
            'courses' => ['دوره‌ها', route('education.account.courses')],
            'videos' => ['ویدئوها', route('education.account.videos')],
            'progress' => ['ادامه تماشا', route('education.account.progress')],
        ];
    @endphp

    @include('livewire.account.partials.page-head', [
        'title' => $pageTitle,
        'subtitle' => $pageSubtitle,
    ])

    <div class="acc-card" style="margin-bottom:14px;">
        <div style="display:flex;flex-wrap:wrap;gap:8px;padding:14px 16px;">
            @foreach ($tabs as $key => [$label, $href])
                <a class="acc-btn {{ $tab === $key ? 'acc-btn--primary' : 'acc-btn--ghost' }}" href="{{ $href }}">{{ $label }}</a>
            @endforeach
            <a class="acc-btn acc-btn--ghost" href="{{ route('education.index') }}">خرید آموزش</a>
        </div>
    </div>

    @if ($tab === 'home' || $tab === 'progress')
        <div class="acc-card" style="margin-bottom:14px;">
            <div style="padding:16px 18px 6px;">
                <h2 class="acc-page-title">ادامه تماشا</h2>
            </div>
            @forelse ($payload['continue'] as $row)
                @if ($row->video)
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 18px;border-top:1px solid var(--acc-border);">
                        <a class="acc-link" href="{{ route('education.videos.watch', ['video' => $row->video->slug]) }}">{{ $row->video->title }}</a>
                        <span class="acc-badge acc-badge--info">{{ (int) $row->percent }}٪</span>
                    </div>
                @endif
            @empty
                <div class="acc-empty">
                    <i class="fas fa-play"></i>
                    <span>ویدئوی نیمه‌تمامی ندارید.</span>
                </div>
            @endforelse
        </div>
    @endif

    @if ($tab === 'home' || $tab === 'courses')
        <div class="acc-card" style="margin-bottom:14px;">
            <div style="padding:16px 18px 6px;">
                <h2 class="acc-page-title">آموزش‌های من</h2>
            </div>
            @forelse ($payload['courses'] as $course)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 18px;border-top:1px solid var(--acc-border);">
                    <a class="acc-link" href="{{ route('education.courses.show', ['course' => $course->slug]) }}">{{ $course->title }}</a>
                    <span class="acc-badge acc-badge--neutral">دوره</span>
                </div>
            @empty
                <div class="acc-empty">
                    <i class="fas fa-graduation-cap"></i>
                    <span>هنوز دوره‌ای در حساب شما فعال نشده است.</span>
                </div>
            @endforelse
        </div>

        @foreach ($payload['modules'] as $module)
            @if ($module->course)
                <section class="acc-card" style="margin-bottom:14px;">
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:16px 18px;">
                        <div>
                            <h3 class="acc-page-title"><i class="fas fa-lock-open" aria-hidden="true"></i> {{ $module->title }}</h3>
                            <p class="acc-page-sub">
                                {{ $module->course->title }}
                                <span class="acc-badge acc-badge--success">دسترسی فعال</span>
                            </p>
                        </div>
                        <a class="acc-btn acc-btn--ghost" href="{{ route('education.courses.show', ['course' => $module->course->slug]) }}#module-{{ $module->id }}">مشاهده آموزش</a>
                    </div>
                    @foreach ($module->chapters->where('is_published', true) as $chapter)
                        <div style="padding:0 18px 14px;border-top:1px solid var(--acc-border);">
                            @if ($chapter->description !== \Packages\Education\Models\Chapter::MODULE_VIDEOS)
                                <h4 style="margin:12px 0 8px;font-size:13px;font-weight:700;">{{ $chapter->title }}</h4>
                            @endif
                            @foreach ($chapter->videos->where('is_published', true) as $video)
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:8px 0;">
                                    <span>{{ $video->title }}</span>
                                    <a class="acc-link" href="{{ route('education.videos.watch', ['video' => $video->slug]) }}">پخش</a>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </section>
            @endif
        @endforeach
    @endif

    @if ($tab === 'home' || $tab === 'videos')
        <div class="acc-card" style="margin-bottom:14px;">
            <div style="padding:16px 18px 6px;">
                <h2 class="acc-page-title">ویدئوهای خریداری‌شده</h2>
            </div>
            @forelse ($payload['videos'] as $video)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 18px;border-top:1px solid var(--acc-border);">
                    <a class="acc-link" href="{{ route('education.videos.watch', ['video' => $video->slug]) }}">{{ $video->title }}</a>
                </div>
            @empty
                <div class="acc-empty">
                    <i class="fas fa-video"></i>
                    <span>ویدئوی تکی خریداری‌شده‌ای ندارید. اگر ماژول یا دوره دارید، از فهرست همان دوره وارد شوید.</span>
                </div>
            @endforelse
        </div>
    @endif

    <div class="acc-card">
        <div style="padding:16px 18px 6px;">
            <h2 class="acc-page-title">منبع دسترسی‌ها</h2>
        </div>
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>موضوع</th>
                        <th>منبع</th>
                        <th>شروع</th>
                        <th>پایان</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payload['grants'] as $grant)
                        <tr>
                            <td>{{ $grant->subject_label }}</td>
                            <td>{{ $grant->sourceLabel() }}</td>
                            <td>{{ fa_date($grant->starts_at) }}</td>
                            <td>{{ fa_date($grant->ends_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">مجوزی ثبت نشده است.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
