@extends('layouts.public')

@section('title_suffix', ' - دسته‌بندی‌ها')

@section('content')
@php
    $sections = [];
    foreach ($softwareGroups as $group) {
        $sections[] = [
            'key' => 'sw-'.md5($group['title']),
            'title' => $group['title'],
            'icon' => $group['icon'] ?? 'fas fa-box',
            'allUrl' => route('pricing'),
            'allLabel' => 'مشاهده همه نرم‌افزارها',
            'groups' => [
                [
                    'label' => $group['title'],
                    'items' => collect($group['items'] ?? [])->map(fn ($item) => [
                        'label' => $item['label'],
                        'url' => $item['url'],
                        'icon' => $group['icon'] ?? 'fas fa-box',
                    ])->all(),
                ],
            ],
        ];
    }
    foreach ($hardwareGroups as $group) {
        $sections[] = [
            'key' => 'hw-'.md5($group['title']),
            'title' => $group['title'],
            'icon' => $group['icon'] ?? 'fas fa-microchip',
            'allUrl' => ($group['items'][0]['url'] ?? null) ?: route('shop.index'),
            'allLabel' => 'مشاهده همه محصولات این دسته',
            'groups' => [
                [
                    'label' => $group['title'],
                    'items' => collect($group['items'] ?? [])->map(fn ($item) => [
                        'label' => $item['label'],
                        'url' => $item['url'],
                        'icon' => 'fas fa-microchip',
                    ])->all(),
                ],
            ],
        ];
    }

    if ($sections === []) {
        $sections[] = [
            'key' => 'empty',
            'title' => 'فروشگاه',
            'icon' => 'fas fa-store',
            'allUrl' => route('shop.index'),
            'allLabel' => 'ورود به فروشگاه',
            'groups' => [[
                'label' => 'لینک‌های سریع',
                'items' => [
                    ['label' => 'نرم‌افزار', 'url' => route('pricing'), 'icon' => 'fas fa-calculator'],
                    ['label' => 'سخت‌افزار', 'url' => route('shop.index'), 'icon' => 'fas fa-microchip'],
                    ['label' => 'مشاوره', 'url' => route('consultation.booking'), 'icon' => 'fas fa-calendar-check'],
                ],
            ]],
        ];
    }

    $extraLinks = [
        ['label' => 'مقالات و اخبار', 'url' => route('articles.index'), 'icon' => 'fas fa-newspaper'],
        ...(\Illuminate\Support\Facades\Route::has('education.index') ? [['label' => 'آموزش‌های ویدیویی', 'url' => route('education.index'), 'icon' => 'fas fa-graduation-cap']] : []),
        ['label' => 'خدمات', 'url' => route('services'), 'icon' => 'fas fa-screwdriver-wrench'],
        ['label' => 'همکاری در فروش', 'url' => route('affiliate'), 'icon' => 'fas fa-handshake'],
        ['label' => 'درباره ما', 'url' => route('about'), 'icon' => 'fas fa-building'],
        ['label' => 'تماس با ما', 'url' => route('contact'), 'icon' => 'fas fa-headset'],
    ];
@endphp

<div class="kpa-app-browse"
     x-data="{ active: '{{ $sections[0]['key'] }}' }">
    <div class="kpa-app-browse__split">
        <aside class="kpa-app-browse__rail" aria-label="دسته‌های اصلی">
            @foreach ($sections as $section)
                <button type="button"
                        class="kpa-app-browse__rail-item"
                        :class="{ 'is-active': active === '{{ $section['key'] }}' }"
                        @click="active = '{{ $section['key'] }}'">
                    <span class="kpa-app-browse__rail-icon"><i class="{{ $section['icon'] }}"></i></span>
                    <span>{{ \Illuminate\Support\Str::limit($section['title'], 16) }}</span>
                </button>
            @endforeach
            <button type="button"
                    class="kpa-app-browse__rail-item"
                    :class="{ 'is-active': active === 'more' }"
                    @click="active = 'more'">
                <span class="kpa-app-browse__rail-icon"><i class="fas fa-ellipsis"></i></span>
                <span>بیشتر</span>
            </button>
        </aside>

        <div class="kpa-app-browse__pane">
            @foreach ($sections as $section)
                <div x-show="active === '{{ $section['key'] }}'" x-cloak>
                    <a href="{{ $section['allUrl'] }}" class="kpa-app-browse__all">
                        <span><i class="fas fa-border-all" style="margin-left:6px;color:#076E57"></i>{{ $section['allLabel'] }}</span>
                        <i class="fas fa-chevron-left"></i>
                    </a>

                    @foreach ($section['groups'] as $gi => $group)
                        <div class="kpa-app-browse__acc {{ $gi === 0 ? 'is-open' : '' }}"
                             x-data="{ open: {{ $gi === 0 ? 'true' : 'false' }} }"
                             :class="{ 'is-open': open }">
                            <button type="button" class="kpa-app-browse__acc-btn" @click="open = !open">
                                <span>{{ $group['label'] }}</span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="kpa-app-browse__acc-body" x-show="open">
                                <div class="kpa-app-browse__items">
                                    @foreach ($group['items'] as $item)
                                        <a href="{{ $item['url'] }}" class="kpa-app-browse__item">
                                            <span class="kpa-app-browse__item-icon"><i class="{{ $item['icon'] }}"></i></span>
                                            <span>{{ $item['label'] }}</span>
                                        </a>
                                    @endforeach
                                    <a href="{{ $section['allUrl'] }}" class="kpa-app-browse__item">
                                        <span class="kpa-app-browse__item-icon"><i class="fas fa-th"></i></span>
                                        <span>مشاهده همه</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach

            <div x-show="active === 'more'" x-cloak>
                <div class="kpa-app-browse__acc is-open" x-data="{ open: true }" :class="{ 'is-open': open }">
                    <button type="button" class="kpa-app-browse__acc-btn" @click="open = !open">
                        <span>صفحات و خدمات</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="kpa-app-browse__acc-body" x-show="open">
                        <div class="kpa-app-browse__items">
                            @foreach ($extraLinks as $item)
                                <a href="{{ $item['url'] }}" class="kpa-app-browse__item">
                                    <span class="kpa-app-browse__item-icon"><i class="{{ $item['icon'] }}"></i></span>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Desktop fallback list (visible ≥768 via CSS override) --}}
<div class="kpa-app-browse-desktop hidden md:block" style="padding:2rem 1.25rem;max-width:960px;margin:0 auto;">
    <h1 style="font-size:1.5rem;font-weight:900;color:#042530;margin-bottom:1rem;">دسته‌بندی‌ها</h1>
    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem;">
        @foreach ($softwareGroups as $group)
            @php $first = $group['items'][0] ?? null; @endphp
            <a href="{{ $first['url'] ?? route('pricing') }}" style="padding:1rem;border:1px solid #E8EBE9;border-radius:12px;text-decoration:none;color:#13141C;">
                <strong>{{ $group['title'] }}</strong>
                <div style="font-size:.8rem;color:#454C59;margin-top:.35rem;">{{ count($group['items'] ?? []) }} محصول</div>
            </a>
        @endforeach
        @foreach ($hardwareGroups as $group)
            @php $first = $group['items'][0] ?? null; @endphp
            <a href="{{ $first['url'] ?? route('shop.index') }}" style="padding:1rem;border:1px solid #E8EBE9;border-radius:12px;text-decoration:none;color:#13141C;">
                <strong>{{ $group['title'] }}</strong>
                <div style="font-size:.8rem;color:#454C59;margin-top:.35rem;">{{ count($group['items'] ?? []) }} مورد</div>
            </a>
        @endforeach
    </div>
</div>
@endsection
