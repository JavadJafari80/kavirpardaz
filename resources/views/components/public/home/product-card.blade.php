@props([
    'banner' => 'green',       // green | gold | teal
    'tag' => null,             // برچسب گوشه کارت
    'tagIcon' => 'fas fa-fire',
    'kicker',
    'title',
    'subtitle',
    'icon' => 'fas fa-building',
    'metaNote' => null,        // متن کوچک سمت راست متا
    'metaChip' => null,        // چیپ سمت چپ متا
    'features' => [],          // آرایه ویژگی‌ها
    'priceLabel' => 'تعرفه رسمی:',
    'priceNote' => null,
    'priceValue' => 'استعلام آنلاین',
    'ctaPrimary' => ['label' => 'محاسبه قیمت', 'url' => '#', 'style' => 'solid', 'icon' => 'fas fa-calculator'],
    'ctaSecondary' => null,    // ['label', 'url', 'style', 'icon']
])
@php
    $bannerClass = 'kph-banner-'.$banner;
    $tagClass = ['green' => 'kph-cta-solid', 'gold' => 'kph-cta-gold', 'teal' => 'kph-cta-solid'][$banner] ?? 'kph-cta-solid';
    $primaryStyle = 'kph-cta-'.$ctaPrimary['style'];
    $secondaryStyle = 'kph-cta-'.($ctaSecondary['style'] ?? 'outline');
@endphp

<article class="kph-card">
    @if ($tag)
        <span class="kph-card-tag {{ $tagClass }}"><i class="{{ $tagIcon }}"></i> {{ $tag }}</span>
    @endif

    <div class="kph-card-banner {{ $bannerClass }}">
        <span class="blob"></span>
        <div class="kph-card-banner-inner">
            <div>
                <span class="kicker">{{ $kicker }}</span>
                <h3>{{ $title }}</h3>
                <p class="sub">{{ $subtitle }}</p>
            </div>
            <span class="ico-box"><i class="{{ $icon }}"></i></span>
        </div>
    </div>

    <div class="kph-card-body">
        <div class="kph-card-meta">
            @if ($metaNote)
                <span>{{ $metaNote }}</span>
            @endif
            @if ($metaChip)
                <span class="chip">{{ $metaChip }}</span>
            @endif
        </div>

        <ul class="kph-card-features">
            @foreach ($features as $feature)
                <li><i class="fas fa-check-circle"></i><span>{{ $feature }}</span></li>
            @endforeach
        </ul>

        <div class="kph-card-price">
            <div>
                <span>{{ $priceLabel }}</span>
                @if ($priceNote)
                    <span class="d-block" style="display:block; color:#1D5948; font-weight:700;">{{ $priceNote }}</span>
                @endif
            </div>
            <div class="value">
                {{ $priceValue }}
                <small>بدون نیاز به تماس تلفنی</small>
            </div>
        </div>

        <div class="kph-card-ctas">
            <a href="{{ $ctaPrimary['url'] }}" class="{{ $primaryStyle }}">
                {{ $ctaPrimary['label'] }} <i class="{{ $ctaPrimary['icon'] }}"></i>
            </a>
            @if ($ctaSecondary)
                <a href="{{ $ctaSecondary['url'] }}" class="{{ $secondaryStyle }}">
                    {{ $ctaSecondary['label'] }} <i class="{{ $ctaSecondary['icon'] ?? 'fas fa-headset' }}"></i>
                </a>
            @endif
        </div>
    </div>
</article>
