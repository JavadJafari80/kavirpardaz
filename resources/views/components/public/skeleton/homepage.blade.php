{{--
  Homepage skeleton — mirrors mobile app-home + desktop home layout.
  Decorative only: no real copy, images, or links.
--}}
<div {{ $attributes->class(['kpa-sk-home']) }} aria-hidden="true" aria-busy="true" role="presentation">
    {{-- Desktop header strip --}}
    <div class="kpa-sk-home__header">
        <div class="kpa-sk-home__header-brand">
            <x-public.skeleton.block class="kpa-sk" style="width:2.75rem;height:2.75rem;background:rgb(255 255 255 / 0.16)" circle />
            <x-public.skeleton.block class="kpa-sk" style="width:9rem;height:1.1rem;background:rgb(255 255 255 / 0.16)" />
        </div>
        <x-public.skeleton.block class="kpa-sk" style="flex:1;max-width:28rem;height:2.35rem;border-radius:999px;background:rgb(255 255 255 / 0.14)" />
        <div class="kpa-sk-home__header-tools">
            <x-public.skeleton.block class="kpa-sk" style="width:6.5rem;height:1rem;background:rgb(255 255 255 / 0.16)" />
            <x-public.skeleton.block class="kpa-sk" style="width:1.75rem;height:1.75rem;background:rgb(255 255 255 / 0.16)" circle />
        </div>
    </div>
    <div class="kpa-sk-home__nav">
        @for ($i = 0; $i < 6; $i++)
            <x-public.skeleton.block class="kpa-sk" style="width:4.5rem;height:0.7rem;background:rgb(255 255 255 / 0.18)" />
        @endfor
    </div>

    {{-- Mobile app header --}}
    <div class="kpa-sk-home__appbar kpa-sk-home__mobile-only">
        <x-public.skeleton.block class="kpa-sk" style="width:2.25rem;height:2.25rem" circle />
        <x-public.skeleton.block class="kpa-sk" style="flex:1;height:2.35rem;border-radius:999px" soft />
        <x-public.skeleton.block class="kpa-sk" style="width:2.25rem;height:2.25rem" circle />
    </div>

    {{-- Mobile hero promo --}}
    <div class="kpa-sk-home__hero-app kpa-sk-home__mobile-only">
        <x-public.skeleton.text size="xl" :widths="[72]" />
        <x-public.skeleton.text size="sm" :widths="[90]" />
        <x-public.skeleton.text size="sm" :widths="[58]" />
    </div>

    {{-- Mobile rails --}}
    <div class="kpa-sk-home__wrap kpa-sk-home__mobile-only">
        <x-public.skeleton.section>
            <div class="kpa-sk-rail">
                <x-public.skeleton.block class="kpa-sk" xl style="height:8.5rem;flex:0 0 38%" soft />
                @for ($i = 0; $i < 3; $i++)
                    <x-public.skeleton.product-card compact />
                @endfor
            </div>
        </x-public.skeleton.section>

        <x-public.skeleton.section>
            <div class="kpa-sk-rail">
                <x-public.skeleton.block class="kpa-sk" xl style="height:8.5rem;flex:0 0 38%" soft />
                @for ($i = 0; $i < 3; $i++)
                    <x-public.skeleton.product-card compact />
                @endfor
            </div>
        </x-public.skeleton.section>

        <x-public.skeleton.section :action="false">
            <div class="kpa-sk-grid kpa-sk-grid--2">
                @for ($i = 0; $i < 4; $i++)
                    <x-public.skeleton.card :lines="1" :button="false" />
                @endfor
            </div>
        </x-public.skeleton.section>
    </div>

    {{-- Desktop body --}}
    <div class="kpa-sk-home__desktop">
        <section class="kpa-sk-home__hero">
            <div class="kpa-sk-home__hero-copy">
                <x-public.skeleton.block class="kpa-sk kpa-sk--pill" style="width:14rem;height:1.6rem" soft />
                <x-public.skeleton.text size="title" :widths="[92]" />
                <x-public.skeleton.text size="title" :widths="[78]" />
                <x-public.skeleton.text :lines="3" size="sm" :widths="[100, 96, 70]" />
                <div class="kpa-sk-home__cta-row">
                    <x-public.skeleton.button size="lg" />
                    <x-public.skeleton.button size="lg" />
                </div>
                <div class="kpa-sk-home__trust">
                    @for ($i = 0; $i < 3; $i++)
                        <div class="kpa-sk-home__trust-item">
                            <x-public.skeleton.block class="kpa-sk" style="width:2.25rem;height:2.25rem" lg soft />
                            <x-public.skeleton.text size="sm" :widths="['4.5rem']" style="width:4.5rem" />
                        </div>
                    @endfor
                </div>
            </div>
            <x-public.skeleton.image variant="hero" />
        </section>

        <div class="kpa-sk-home__cats">
            <div class="kpa-sk-section__head" style="margin-bottom:1rem">
                <x-public.skeleton.text size="xl" :widths="[28]" />
                <x-public.skeleton.text size="sm" :widths="['8rem']" style="width:8rem" />
            </div>
            <div class="kpa-sk-grid kpa-sk-grid--5">
                @for ($i = 0; $i < 5; $i++)
                    <div class="kpa-sk-card" style="align-items:center;text-align:center">
                        <x-public.skeleton.block class="kpa-sk" style="width:3.5rem;height:3.5rem;margin-inline:auto" lg soft />
                        <x-public.skeleton.text size="sm" :widths="[70]" />
                        <x-public.skeleton.text size="sm" :widths="[55]" />
                    </div>
                @endfor
            </div>
        </div>

        <div class="kpa-sk-home__banner">
            <x-public.skeleton.text size="xl" :widths="[42]" />
            <x-public.skeleton.text :lines="2" size="sm" />
            <div class="kpa-sk-home__cta-row">
                <x-public.skeleton.button />
                <x-public.skeleton.button />
            </div>
        </div>

        <div class="kpa-sk-home__split">
            <div class="kpa-sk-home__panel">
                <x-public.skeleton.text size="xl" :widths="[48]" />
                <x-public.skeleton.text :lines="3" size="sm" />
                <x-public.skeleton.button />
            </div>
            <div class="kpa-sk-home__panel">
                <x-public.skeleton.text size="xl" :widths="[48]" />
                <x-public.skeleton.text :lines="3" size="sm" />
                <x-public.skeleton.button />
            </div>
        </div>

        <x-public.skeleton.section class="kpa-sk-home__section-wrap kpa-sk-home__hw">
            <x-public.skeleton.product-grid :count="4" :columns="4" />
        </x-public.skeleton.section>

        <x-public.skeleton.section class="kpa-sk-home__section-wrap kpa-sk-home__services">
            <div class="kpa-sk-grid kpa-sk-grid--4">
                @for ($i = 0; $i < 4; $i++)
                    <x-public.skeleton.card :lines="2" />
                @endfor
            </div>
        </x-public.skeleton.section>

        <x-public.skeleton.section class="kpa-sk-home__section-wrap kpa-sk-home__articles">
            <div class="kpa-sk-grid kpa-sk-grid--3">
                @for ($i = 0; $i < 3; $i++)
                    <x-public.skeleton.card :lines="2" :button="true" />
                @endfor
            </div>
        </x-public.skeleton.section>

        <div class="kpa-sk-home__section-wrap" style="margin-bottom:1.5rem;padding:1.5rem;border-radius:1.5rem;background:#042530">
            <div style="display:grid;gap:0.85rem;max-width:36rem">
                <x-public.skeleton.block class="kpa-sk" style="height:1.5rem;width:70%;background:rgb(255 255 255 / 0.14)" />
                <x-public.skeleton.block class="kpa-sk" style="height:0.75rem;width:100%;background:rgb(255 255 255 / 0.1)" />
                <x-public.skeleton.block class="kpa-sk" style="height:0.75rem;width:80%;background:rgb(255 255 255 / 0.1)" />
                <x-public.skeleton.block class="kpa-sk" style="height:2.75rem;width:11rem;border-radius:14px;background:rgb(200 162 74 / 0.35)" />
            </div>
        </div>
    </div>

    <footer class="kpa-sk-home__footer">
        <div style="display:grid;gap:0.65rem">
            <x-public.skeleton.block class="kpa-sk" style="height:1.1rem;width:10rem" />
            <x-public.skeleton.block class="kpa-sk" style="height:0.7rem;width:100%" />
            <x-public.skeleton.block class="kpa-sk" style="height:0.7rem;width:85%" />
        </div>
        <div style="display:grid;gap:0.55rem">
            @for ($i = 0; $i < 4; $i++)
                <x-public.skeleton.block class="kpa-sk" style="height:0.7rem;width:70%" />
            @endfor
        </div>
        <div style="display:grid;gap:0.55rem">
            @for ($i = 0; $i < 3; $i++)
                <x-public.skeleton.block class="kpa-sk" style="height:0.7rem;width:80%" />
            @endfor
        </div>
    </footer>
</div>
