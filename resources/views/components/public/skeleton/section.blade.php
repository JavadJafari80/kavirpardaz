@props([
    'heading' => true,
    'action' => true,
])

<section {{ $attributes->class(['kpa-sk-section']) }} aria-hidden="true">
    @if ($heading)
        <div class="kpa-sk-section__head">
            <x-public.skeleton.text size="xl" :widths="[38]" />
            @if ($action)
                <x-public.skeleton.text size="sm" :widths="['5rem']" style="width: 5rem;" />
            @endif
        </div>
    @endif
    {{ $slot }}
</section>
