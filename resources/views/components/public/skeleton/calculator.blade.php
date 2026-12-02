{{-- Compact calculator / pricing panel skeleton for Livewire wire:loading --}}
@props(['steps' => 3])

<div {{ $attributes->class(['kpa-sk-calc']) }} aria-hidden="true" aria-busy="true">
    <div class="kpa-sk-calc__progress" style="display:flex;gap:0.5rem;margin-bottom:1rem">
        @for ($i = 0; $i < (int) $steps; $i++)
            <x-public.skeleton.block class="kpa-sk" style="flex:1;height:0.4rem;border-radius:999px" soft />
        @endfor
    </div>

    <div class="kpa-sk-card" style="margin-bottom:0.85rem">
        <x-public.skeleton.text size="lg" :widths="[46]" />
        <x-public.skeleton.text :lines="2" size="sm" />
        <div class="kpa-sk-grid kpa-sk-grid--2" style="margin-top:0.5rem">
            <x-public.skeleton.block class="kpa-sk" lg style="height:3.25rem" soft />
            <x-public.skeleton.block class="kpa-sk" lg style="height:3.25rem" soft />
            <x-public.skeleton.block class="kpa-sk" lg style="height:3.25rem" soft />
            <x-public.skeleton.block class="kpa-sk" lg style="height:3.25rem" soft />
        </div>
    </div>

    <div class="kpa-sk-card">
        <x-public.skeleton.text size="sm" :widths="[30]" />
        <x-public.skeleton.text size="title" :widths="[55]" />
        <x-public.skeleton.button class="mt-2" block />
    </div>
</div>
