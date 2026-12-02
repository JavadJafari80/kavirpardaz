@props([
    'banner' => 'green',       // green | blue | teal | rahkaran
    'tag' => null,             // برچسب گوشه کارت
    'tagIcon' => 'fas fa-fire',
    'kicker',
    'title',
    'subtitle',
    'icon' => 'fas fa-building',
    'logo' => null,            // مسیر عمومی لوگو محصول
    'metaNote' => null,        // متن کوچک سمت راست متا
    'metaChip' => null,        // چیپ سمت چپ متا
    'features' => [],          // آرایه ویژگی‌ها
    'priceLabel' => 'تعرفه رسمی:',
    'priceNote' => null,
    'priceValue' => 'استعلام آنلاین',
    'priceHint' => 'بدون نیاز به تماس تلفنی',
    'ctaPrimary' => ['label' => 'محاسبه قیمت', 'url' => '#', 'style' => 'solid', 'icon' => 'fas fa-calculator'],
    'ctaSecondary' => null,    // ['label', 'url', 'style', 'icon']
])
@php
    $bannerClass = 'kph-banner-'.$banner;
    $tagClass = [
        'green' => 'kph-cta-solid',
        'blue' => 'kph-cta-blue',
        'teal' => 'kph-cta-teal',
        'gold' => 'kph-cta-gold',
        'navy' => 'kph-cta-rahkaran',
        'rahkaran' => 'kph-cta-rahkaran',
    ][$banner] ?? 'kph-cta-solid';
    $primaryStyle = 'kph-cta-'.$ctaPrimary['style'];
    $secondaryStyle = 'kph-cta-'.($ctaSecondary['style'] ?? 'outline');
@endphp

<article class="kph-card" data-tone="{{ $banner === 'navy' ? 'rahkaran' : $banner }}">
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
            <span class="ico-box {{ $logo ? 'ico-box--logo' : '' }}">
                @if ($logo)
                    <img src="{{ asset($logo) }}" alt="{{ $title }}" loading="lazy">
                @else
                    <i class="{{ $icon }}"></i>
                @endif
            </span>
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
                    <span class="d-block kph-card-price__note">{{ $priceNote }}</span>
                @endif
            </div>
            <div class="value">
                {{ $priceValue }}
                @if ($priceHint)
                    <small>{{ $priceHint }}</small>
                @endif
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
