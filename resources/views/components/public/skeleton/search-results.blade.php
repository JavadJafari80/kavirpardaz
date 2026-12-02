@props(['count' => 4])

<div {{ $attributes->class(['kpa-sk-search-list']) }} aria-hidden="true" aria-busy="true">
    @for ($i = 0; $i < (int) $count; $i++)
        <div class="kpa-sk-search-row">
            <x-public.skeleton.image variant="thumb" />
            <div class="kpa-sk-search-row__meta">
                <x-public.skeleton.text size="sm" :widths="[70]" />
                <x-public.skeleton.text size="sm" :widths="[42]" />
            </div>
        </div>
    @endfor
</div>
