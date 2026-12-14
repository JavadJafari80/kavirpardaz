@php
    use App\Helpers\FormatHelper;
    $productImage = $course->coverUrl();
    if (! $productImage) {
        $productFile = [
            'amoozesh-sepidar' => 'img/education/banners/sepidar.jpg',
            'amoozesh-sepidar-abri' => 'img/education/banners/sepidar-cloud.jpg',
            'amoozesh-rahkaran' => 'img/education/banners/rahkaran.jpg',
            'amoozesh-dasht' => 'img/education/banners/dasht.jpg',
        ][$course->slug] ?? null;
        if ($productFile && is_file(public_path($productFile))) {
            $productImage = asset($productFile);
        }
    }
@endphp
<div>
    <link rel="stylesheet" href="{{ route('education.assets.css') }}?v={{ filemtime(base_path('packages/Education/resources/assets/css/education.css')) }}">
    <div class="edu-wrap edu-course">
        @if (session('education_notice'))
            <p class="edu-course__alert" role="status">{{ session('education_notice') }}</p>
        @endif

        <nav class="edu-crumbs" aria-label="مسیر">
            <a href="{{ route('education.index') }}">آموزش‌های ویدیویی</a>
            <span aria-hidden="true">/</span>
            @if ($course->category)<span>{{ $course->category->name }}</span><span aria-hidden="true">/</span>@endif
            <span>{{ $course->title }}</span>
        </nav>

        <header class="edu-course__hero">
            <div class="edu-course__copy">
                @if ($course->category)
                    <p class="edu-kicker">{{ $course->category->name }}</p>
                @endif
                <h1 class="edu-course__title">{{ $course->title }}</h1>
                @if ($course->excerpt || $course->description)
                    <p class="edu-course__lead">{{ $course->excerpt ?: $course->description }}</p>
                @endif
                <ul class="edu-course__facts">
                    @if ($course->instructor_name)<li>مدرس: {{ $course->instructor_name }}</li>@endif
                    <li>{{ $course->levelLabel() }}</li>
                    <li>{{ FormatHelper::faNum($moduleCount) }} ماژول آموزشی</li>
                </ul>
                <a class="edu-btn" href="#modules">مشاهده مسیر یادگیری</a>
            </div>

            <div class="edu-course__media">
                @if ($introEmbedUrl)
                    <div class="edu-course__media-label">
                        <h2>ویدیوی معرفی</h2>
                        <span class="edu-badge">رایگان</span>
                    </div>
                    <div class="edu-player">
                        <iframe src="{{ $introEmbedUrl }}" title="{{ $intro->title }}" allow="autoplay; fullscreen; encrypted-media" allowfullscreen></iframe>
                    </div>
                @elseif ($introMediaUrl)
                    <div class="edu-course__media-label">
                        <h2>ویدیوی معرفی</h2>
                        <span class="edu-badge">رایگان</span>
                    </div>
                    <div class="edu-player">
                        <video controls playsinline preload="metadata">
                            <source src="{{ $introMediaUrl }}">
                        </video>
                    </div>
                @else
                    <div class="edu-course__media-label">
                        <h2>ویدیوی معرفی</h2>
                    </div>
                    <div class="edu-player edu-player--poster" aria-label="ویدیوی معرفی">
                        @if ($productImage)
                            <img src="{{ $productImage }}" alt="{{ $course->title }}">
                        @endif
                        <span class="edu-course__play" aria-hidden="true"><i class="fas fa-play"></i></span>
                    </div>
                @endif
            </div>
        </header>

        @if ($course->description && $course->description !== $course->excerpt)
            <section class="edu-course__about" aria-label="درباره دوره">
                <h2>درباره این دوره</h2>
                <div class="edu-course__about-copy">{!! nl2br(e($course->description)) !!}</div>
            </section>
        @endif

        @if (($bundleQuote['status'] ?? '') === 'ready')
            <section class="edu-course__bundle" aria-label="خرید یکجای دوره">
                <div>
                    <strong class="edu-price">{{ education_money($bundleQuote['total']) }}</strong>
                    <p class="edu-meta">{{ (int) $bundleQuote['count'] }} ماژول</p>
                    <p class="edu-card-note">{{ $bundleQuote['note'] }}</p>
                    @if (! empty($bundleQuote['discount_percent']))
                        <p class="edu-card-note">{{ rtrim(rtrim(number_format((float) $bundleQuote['discount_percent'], 2, '.', ''), '0'), '.') }}٪ تخفیف روی جمع ماژول‌ها</p>
                    @endif
                </div>
                <button type="button" class="edu-btn" wire:click="buyCourse({{ (int) $course->id }})">خرید یکجای دوره</button>
            </section>
        @elseif (($bundleQuote['status'] ?? '') === 'inquiry')
            <section class="edu-course__bundle" aria-label="قیمت دوره">
                <div>
                    <strong class="edu-price">استعلام قیمت دوره</strong>
                    <p class="edu-card-note">تا مشخص شدن قیمت همه ماژول‌ها، خرید یکجا بسته است. هر ماژول را همچنان می‌توانید جداگانه هماهنگ کنید.</p>
                </div>
            </section>
        @endif

        <section id="modules" class="edu-course__path" aria-labelledby="path-title">
            <div class="edu-course__path-head">
                @php
                    $pathSubject = trim(str_replace(['آموزش ویدیویی', 'آموزش'], '', $course->title));
                @endphp
                <h2 id="path-title">مسیر یادگیری{{ $pathSubject !== '' ? ' '.$pathSubject : '' }}</h2>
                <p>هر ماژول را می‌توانید جداگانه بخرید. خرید یکجای دوره فقط ماژول‌های همین لحظه را باز می‌کند.</p>
            </div>

            @forelse ($modules as $row)
                @php $module = $row['model']; @endphp
                <article class="edu-path {{ $row['open'] ? 'is-open' : 'is-locked' }}" id="module-{{ $module->id }}">
                    <div class="edu-path__grid">
                        <div>
                            <p class="edu-path__index">ماژول {{ FormatHelper::faNum($loop->iteration) }}</p>
                            <h3>
                                @if ($row['open'])
                                    <i class="fas fa-lock-open" aria-hidden="true"></i>
                                @else
                                    <i class="fas fa-lock" aria-hidden="true"></i>
                                @endif
                                {{ $module->title }}
                            </h3>
                            <p class="edu-path__meta">
                                <span>{{ FormatHelper::faNum($module->chapters->where('is_published', true)->count()) }} فصل</span>
                                <span>{{ FormatHelper::faNum((int) $row['videoCount']) }} ویدئو</span>
                                @if ($row['open'])
                                    <span class="edu-path__access is-open"><i class="fas fa-lock-open" aria-hidden="true"></i> دسترسی فعال</span>
                                @else
                                    <span class="edu-path__access"><i class="fas fa-lock" aria-hidden="true"></i> دسترسی ندارید</span>
                                @endif
                            </p>
                            @if ($module->description)
                                <p class="edu-path__desc">{{ $module->description }}</p>
                            @endif
                            @php
                                $syllabus = collect($row['chapters'])->pluck('title')->filter()->values();
                            @endphp
                            @if ($syllabus->isNotEmpty())
                                <p class="edu-path__syllabus">{{ $syllabus->implode('، ') }}</p>
                            @endif
                            @if ($row['notice'])
                                <p class="edu-course__alert" role="status">{{ $row['notice'] }}</p>
                            @endif
                        </div>
                        <div class="edu-path__side">
                            @if ($row['open'])
                                <span class="edu-badge">خریداری‌شده</span>
                            @else
                                <span class="edu-badge lock">قفل است</span>
                            @endif
                            <strong class="edu-price">{{ $row['priceLabel'] }}</strong>
                            @if ($row['open'])
                                <a class="edu-btn ghost" href="#module-{{ $module->id }}-lessons" onclick="var box=document.getElementById(this.getAttribute('href').slice(1)); if(box){box.open=true;}">مشاهده آموزش‌ها</a>
                            @elseif ($row['purchasable'])
                                <button type="button" class="edu-btn" wire:click="buyModule({{ $module->id }})" wire:loading.attr="disabled" wire:target="buyModule">
                                    <span wire:loading.remove wire:target="buyModule">خرید آموزش این ماژول</span>
                                    <span wire:loading wire:target="buyModule">در حال انتقال به پرداخت</span>
                                </button>
                            @else
                                <a class="edu-btn ghost" href="{{ route('consultation.booking') }}">هماهنگی خرید</a>
                            @endif
                        </div>
                    </div>

                    @if ($row['open'])
                        <details class="edu-drop" id="module-{{ $module->id }}-lessons" @if ((int) $openModuleId === (int) $module->id) open @endif>
                            <summary>مشاهده آموزش‌ها</summary>
                            @forelse ($row['chapters'] as $chapter)
                                <div class="edu-drop__chapter">
                                    @if ($chapter['title'])<h4>{{ $chapter['title'] }}</h4>@endif
                                    @if ($chapter['description'])<p class="edu-meta">{{ $chapter['description'] }}</p>@endif
                                    @forelse ($chapter['videos'] as $video)
                                        <div class="edu-lesson">
                                            <div>
                                                <strong>{{ $video['title'] }}</strong>
                                                @if ($video['description'])<p class="edu-meta">{{ $video['description'] }}</p>@endif
                                            </div>
                                            <span class="edu-row">
                                                @if ($video['watchUrl'])
                                                    <a class="edu-btn ghost" href="{{ $video['watchUrl'] }}">پخش</a>
                                                @endif
                                                @if ($video['downloadUrl'])
                                                    <a class="edu-btn ghost" href="{{ $video['downloadUrl'] }}">دانلود</a>
                                                @endif
                                            </span>
                                        </div>
                                        @foreach ($video['attachments'] as $file)
                                            <div class="edu-lesson">
                                                <span>{{ $file['title'] }}</span>
                                                <a href="{{ $file['url'] }}">دانلود فایل</a>
                                            </div>
                                        @endforeach
                                    @empty
                                        @if ($chapter['title'])
                                            <p class="edu-path__pending">ویدیوی این سرفصل هنوز منتشر نشده است.</p>
                                        @endif
                                    @endforelse
                                </div>
                            @empty
                                <p class="edu-path__pending">سرفصل منتشرشده‌ای برای این ماژول نیست.</p>
                            @endforelse
                        </details>
                    @else
                        <div class="edu-drop is-locked">
                            <details>
                                <summary>سرفصل‌ها</summary>
                                @forelse ($row['chapters'] as $chapter)
                                    <div class="edu-drop__chapter">
                                        @if ($chapter['title'])<h4>{{ $chapter['title'] }}</h4>@endif
                                        @forelse ($chapter['videos'] as $video)
                                            <div class="edu-lesson">
                                                <span>{{ $video['title'] }}</span>
                                                @if ($video['watchUrl'])
                                                    <a class="edu-btn ghost" href="{{ $video['watchUrl'] }}">پخش رایگان</a>
                                                @else
                                                    <span class="edu-badge lock">خریداری نشده</span>
                                                @endif
                                            </div>
                                        @empty
                                        @endforelse
                                    </div>
                                @empty
                                    <p class="edu-path__pending">سرفصل‌ها پس از انتشار اینجا دیده می‌شوند.</p>
                                @endforelse
                            </details>
                        </div>
                    @endif
                </article>
            @empty
                <div class="edu-course__empty">
                    <h3>ماژول منتشرشده‌ای برای این دوره نیست</h3>
                    <p>با انتشار ماژول‌ها، مسیر یادگیری و قیمت هر بخش در همین صفحه قرار می‌گیرد.</p>
                </div>
            @endforelse
        </section>

        <section class="edu-course__guide" aria-label="راهنمای خرید">
            <h2>خرید مستقل ماژول‌ها</h2>
            <ul>
                <li>هر ماژول قیمت و مجوز خودش را دارد.</li>
                <li>مبلغ خرید همان قیمت ثبت‌شده در سیستم است.</li>
                <li>اگر قیمت استعلامی باشد، هماهنگی با واحد فروش لازم است.</li>
            </ul>
            <p class="edu-course__guide-links">
                <a class="edu-btn ghost" href="{{ route('education.account') }}">آموزش‌های من</a>
                <a class="edu-btn ghost" href="{{ route('consultation.booking') }}">ارتباط با فروش</a>
            </p>
        </section>

        @if ($related->isNotEmpty())
            <section class="edu-course__related" aria-label="دوره‌های مرتبط">
                <h2>دوره‌های مرتبط</h2>
                <div class="edu-grid">
                    @foreach ($related as $item)
                        @include('education::public.partials.course-card', ['course' => $item])
                    @endforeach
                </div>
            </section>
        @endif

        @php
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'Course',
                'name' => $course->title,
                'description' => $course->seo_description ?: $course->excerpt ?: $course->title,
                'provider' => ['@type' => 'Organization', 'name' => 'کویر پرداز ارگ', 'url' => url('/')],
            ];
        @endphp
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
    </div>
</div>
