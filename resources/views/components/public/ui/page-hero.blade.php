@props([
    'eyebrow' => null,
    'title',
    'lead' => null,
])
<section {{ $attributes->merge(['class' => 'kpa-page-hero']) }}>
    <svg class="kpa-page-hero__blob kpa-page-hero__blob--tl" viewBox="0 0 600 600" aria-hidden="true">
        <path d="M446.5,332.5Q416,415,335.5,453.5Q255,492,174.5,451Q94,410,77,322.5Q60,235,112,160.5Q164,86,253.5,79Q343,72,410,136Q477,200,446.5,332.5Z" fill="#076E57" fill-opacity="0.07"/>
    </svg>
    <svg class="kpa-page-hero__blob kpa-page-hero__blob--br" viewBox="0 0 600 600" aria-hidden="true">
        <path d="M465,342Q432,434,341.5,468.5Q251,503,167,454Q83,405,69.5,310Q56,215,121,144.5Q186,74,280,79.5Q374,85,436,167.5Q498,250,465,342Z" fill="#93B029" fill-opacity="0.12"/>
    </svg>
    <div class="kpa-page-wrap">
        <div class="kpa-page-hero__inner">
            @if ($eyebrow)
                <span class="kpa-page-hero__eyebrow">{{ $eyebrow }}</span>
            @endif
            <h1>{{ $title }}</h1>
            @if ($lead)
                <p>{{ $lead }}</p>
            @endif
            @if (trim($slot) !== '')
                <div class="mt-5 flex flex-wrap gap-2.5">{{ $slot }}</div>
            @endif
        </div>
    </div>
</section>
