@props([
    'image' => true,
    'lines' => 2,
    'button' => false,
])

<div {{ $attributes->class(['kpa-sk-card']) }} aria-hidden="true">
    @if ($image)
        <x-public.skeleton.image />
    @endif
    <div class="kpa-sk-card__body">
        <x-public.skeleton.text size="lg" :widths="[72]" />
        <x-public.skeleton.text :lines="$lines" size="sm" />
        @if ($button)
            <x-public.skeleton.button size="sm" class="mt-1" />
        @endif
    </div>
</div>
