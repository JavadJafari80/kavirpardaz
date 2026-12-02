{{--
  Full-page soft-navigation overlay.
  Shown only while the browser is navigating away (content of next page is not ready yet).
  Does not hide already-rendered SSR content on the current page.
--}}
<div
    id="kpaSkOverlay"
    class="kpa-sk-overlay"
    hidden
    aria-hidden="true"
    aria-busy="false"
    role="status"
>
    <div data-kpa-sk-panel="home" hidden>
        <x-public.skeleton.homepage />
    </div>
    <div data-kpa-sk-panel="shop" hidden>
        <div class="kpa-sk-section" style="max-width:80rem;margin:1rem auto">
            <div class="kpa-sk-section__head">
                <x-public.skeleton.text size="title" :widths="[36]" />
            </div>
            <x-public.skeleton.product-grid :count="8" :columns="4" />
        </div>
    </div>
    <div data-kpa-sk-panel="rahkaran" hidden>
        <div class="kpa-sk-section" style="max-width:70rem;margin:1rem auto">
            <div style="display:grid;gap:1.25rem" class="md:grid md:grid-cols-2">
                <div style="display:grid;gap:0.75rem">
                    <x-public.skeleton.block class="kpa-sk kpa-sk--pill" style="width:10rem;height:1.4rem" soft />
                    <x-public.skeleton.text size="title" :widths="[80]" />
                    <x-public.skeleton.text :lines="3" />
                    <div style="display:flex;gap:0.5rem">
                        <x-public.skeleton.button size="lg" />
                        <x-public.skeleton.button size="lg" />
                    </div>
                </div>
                <x-public.skeleton.image variant="hero" />
            </div>
            <div style="height:1.5rem"></div>
            <x-public.skeleton.product-grid :count="6" :columns="3" />
        </div>
    </div>
    <div data-kpa-sk-panel="default" hidden>
        <div class="kpa-sk-section" style="max-width:48rem;margin:2rem auto">
            <x-public.skeleton.text size="title" :widths="[48]" />
            <div style="height:1rem"></div>
            <x-public.skeleton.text :lines="4" />
            <div style="height:1.25rem"></div>
            <x-public.skeleton.card :lines="3" :button="true" />
            <div style="height:1rem"></div>
            <x-public.skeleton.card :lines="2" />
        </div>
    </div>
</div>
