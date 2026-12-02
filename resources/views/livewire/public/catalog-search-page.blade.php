<div class="kpa-page">
    <x-public.ui.page-hero
        eyebrow="جستجو"
        title="جستجوی محصولات"
        :lead="$term !== '' ? 'نتایج یکپارچه نرم‌افزار و سخت‌افزار برای «'.$term.'»' : 'نتایج یکپارچه نرم‌افزار و سخت‌افزار'"
    />

    <div class="kpa-page-wrap pb-16 max-w-3xl">
        <form method="get" action="{{ route('catalog.search') }}" class="kpa-ui-card p-3 sm:p-4 mb-6 flex items-center gap-2" role="search">
            <span class="w-10 h-10 rounded-xl bg-brand-primary/10 text-brand-primary grid place-items-center shrink-0" aria-hidden="true">
                <i class="fas fa-magnifying-glass"></i>
            </span>
            <input type="text"
                   name="q"
                   value="{{ $term }}"
                   class="flex-1 min-w-0 border-0 bg-transparent text-sm font-semibold text-brand-dark outline-none placeholder:text-brand-muted"
                   placeholder="نام محصول یا نرم‌افزار موردنظر را جستجو کنید..."
                   autocomplete="off">
            <x-public.ui.btn type="submit" variant="dark" size="sm">جستجو</x-public.ui.btn>
        </form>

        @if(mb_strlen($term) < 2)
            <x-public.ui.empty-state
                title="عبارت جستجو کوتاه است"
                lead="حداقل دو کاراکتر وارد کنید."
                icon="fas fa-keyboard"
            />
        @elseif($total === 0)
            <x-public.ui.empty-state
                title="نتیجه‌ای پیدا نشد"
                lead="محصولی با این عبارت پیدا نشد. عبارت دیگری را امتحان کنید."
                icon="fas fa-box-open"
            />
        @else
            <p class="text-xs text-brand-muted mb-4 font-semibold">{{ number_format($total) }} نتیجه</p>
            <div class="grid gap-2.5">
                @foreach($items as $item)
                    <a href="{{ $item['url'] }}"
                       class="kpa-ui-card kpa-ui-card--hover flex gap-3.5 items-center p-3.5 no-underline text-brand-text">
                        <span class="w-11 h-11 rounded-xl bg-brand-bg border border-brand-dark/10 overflow-hidden grid place-items-center shrink-0 text-brand-muted">
                            @if(!empty($item['image']))
                                <img src="{{ $item['image'] }}" alt="" width="44" height="44" class="w-full h-full object-cover" loading="lazy">
                            @else
                                <i class="fas fa-box-open" aria-hidden="true"></i>
                            @endif
                        </span>
                        <span class="flex flex-col gap-1 min-w-0 flex-1">
                            <strong class="text-sm font-extrabold text-brand-dark">{{ $item['label'] }}</strong>
                            <span class="flex flex-wrap gap-2 items-center text-[11px]">
                                @if(!empty($item['meta']))
                                    <span class="text-brand-muted">{{ $item['meta'] }}</span>
                                @endif
                                @if(!empty($item['stock']))
                                    <x-public.ui.badge :tone="$item['stock'] === 'ناموجود' ? 'muted' : 'green'">{{ $item['stock'] }}</x-public.ui.badge>
                                @endif
                                @if(!empty($item['price']))
                                    <span class="font-bold text-brand-primary">{{ $item['price'] }}</span>
                                @endif
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
