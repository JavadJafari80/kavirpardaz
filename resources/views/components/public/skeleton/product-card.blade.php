@props([
    'compact' => false,
])

<div {{ $attributes->class(['kpa-sk-pcard']) }} aria-hidden="true">
    <x-public.skeleton.block class="kpa-sk-pcard__media" soft />
    <div class="kpa-sk-pcard__body">
        <x-public.skeleton.text size="sm" :widths="[88]" />
        <x-public.skeleton.text size="sm" :widths="[54]" />
        @unless ($compact)
            <x-public.skeleton.button size="sm" class="mt-1" style="width: 5.5rem;" />
        @endunless
    </div>
</div>
