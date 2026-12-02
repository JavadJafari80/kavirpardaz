@props(['tone' => 'green']) {{-- green | gold | muted --}}
<span {{ $attributes->merge(['class' => 'kpa-ui-badge kpa-ui-badge--'.$tone]) }}>{{ $slot }}</span>
