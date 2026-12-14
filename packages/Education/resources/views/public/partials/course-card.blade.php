@php
    $cover = $course->coverUrl();
    if (! $cover) {
        $fallback = [
            'amoozesh-sepidar' => 'img/education/banners/sepidar.jpg',
            'amoozesh-sepidar-abri' => 'img/education/banners/sepidar-cloud.jpg',
            'amoozesh-rahkaran' => 'img/education/banners/rahkaran.jpg',
            'amoozesh-dasht' => 'img/education/banners/dasht.jpg',
        ][$course->slug] ?? null;
        if ($fallback && is_file(public_path($fallback))) {
            $cover = asset($fallback);
        }
    }
    $quote = app(\Packages\Education\Services\EducationCourseBundleService::class)->quote($course, auth()->user());
@endphp
<article class="edu-card {{ $course->is_featured ? 'is-featured' : '' }}">
    <a href="{{ route('education.courses.show', ['course' => $course->slug]) }}">
        <span class="edu-cover">
            @if ($course->is_featured)
                <span class="edu-flag">ویژه</span>
            @endif
            @if ($cover)
                <img src="{{ $cover }}" alt="{{ $course->title }}">
            @endif
        </span>
        <div class="edu-card-body">
            <div class="edu-meta">
                @if ($course->category)<span>{{ $course->category->name }}</span>@endif
                <span>{{ $course->levelLabel() }}</span>
            </div>
            <h3>{{ $course->title }}</h3>
            @if ($course->excerpt)<p class="edu-lead">{{ $course->excerpt }}</p>@endif
        </div>
    </a>
    @if ($quote['status'] === 'ready')
        <div class="edu-card-buy">
            <strong class="edu-price">{{ education_money($quote['total']) }}</strong>
            <p class="edu-meta">{{ (int) $quote['count'] }} ماژول</p>
            <p class="edu-card-note">{{ $quote['note'] }}</p>
            @if (! empty($quote['discount_percent']))
                <p class="edu-card-note">{{ rtrim(rtrim(number_format((float) $quote['discount_percent'], 2, '.', ''), '0'), '.') }}٪ تخفیف روی جمع ماژول‌ها</p>
            @endif
            <button type="button" class="edu-btn" wire:click="buyCourse({{ (int) $course->id }})">خرید یکجای دوره</button>
        </div>
    @elseif ($quote['status'] === 'inquiry')
        <div class="edu-card-buy">
            <strong class="edu-price">استعلام قیمت دوره</strong>
            <p class="edu-card-note">تا مشخص شدن قیمت همه ماژول‌ها، خرید یکجا بسته است.</p>
        </div>
    @elseif ($quote['status'] === 'owned')
        <div class="edu-card-buy">
            <span class="edu-badge">دسترسی فعال</span>
        </div>
    @endif
</article>
