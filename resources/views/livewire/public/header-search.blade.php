<div class="kpa-hs"
     x-data
     @keydown.escape.window="$wire.clearAndClose()">
    <form class="kpa-hs__form" wire:submit.prevent="goToAllResults" role="search">
        <span class="kpa-hs__leading" aria-hidden="true">
            <i class="fas fa-magnifying-glass"></i>
        </span>

        <div class="kpa-hs__field">
            <input type="text"
                   id="kpaHsInput"
                   class="kpa-hs__input"
                   inputmode="search"
                   enterkeyhint="search"
                   wire:model.live.debounce.300ms="q"
                   placeholder="نام محصول یا نرم‌افزار موردنظر را جستجو کنید..."
                   autocomplete="off"
                   aria-label="جستجوی محصول"
                   aria-autocomplete="list"
                   aria-controls="kpaHsResults"
                   aria-expanded="{{ $open ? 'true' : 'false' }}">
        </div>

        <button type="button"
                class="kpa-hs__close"
                wire:click="clearAndClose"
                aria-label="بستن جستجو">
            <i class="fas fa-xmark" aria-hidden="true"></i>
        </button>
    </form>

    @if($open || $loading)
        <div class="kpa-hs__dropdown" id="kpaHsResults" role="listbox" aria-label="نتایج جستجو">
            <div class="kpa-hs__status kpa-hs__status--sk" wire:loading.flex wire:target="q" aria-busy="true" aria-live="polite">
                <span class="sr-only">در حال جستجو</span>
                <x-public.skeleton.search-results :count="4" />
            </div>

            <div wire:loading.remove wire:target="q">
                @if($error)
                    <div class="kpa-hs__empty kpa-hs__empty--error" role="alert">{{ $error }}</div>
                @elseif(mb_strlen(trim($q)) >= 2)
                    @forelse($results as $item)
                        <a href="{{ $item['url'] }}"
                           class="kpa-hs__item"
                           role="option"
                           wire:click.prevent="selectResult({{ $loop->index }})">
                            <span class="kpa-hs__thumb">
                                @if(!empty($item['image']))
                                    <img src="{{ $item['image'] }}" alt="" loading="lazy" width="40" height="40">
                                @else
                                    <i class="fas fa-box-open" aria-hidden="true"></i>
                                @endif
                            </span>
                            <span class="kpa-hs__item-body">
                                <span class="kpa-hs__item-label">{{ $item['label'] }}</span>
                                <span class="kpa-hs__item-sub">
                                    @if(!empty($item['meta']))
                                        <span class="kpa-hs__item-meta">{{ $item['meta'] }}</span>
                                    @endif
                                    @if(!empty($item['stock']))
                                        <span class="kpa-hs__item-stock {{ $item['stock'] === 'ناموجود' ? 'is-out' : 'is-in' }}">{{ $item['stock'] }}</span>
                                    @endif
                                    @if(!empty($item['price']))
                                        <span class="kpa-hs__item-price">{{ $item['price'] }}</span>
                                    @endif
                                </span>
                            </span>
                        </a>
                    @empty
                        <div class="kpa-hs__empty">محصولی با این عبارت پیدا نشد.</div>
                    @endforelse

                    @if($totalCount > count($results) && count($results) > 0)
                        <a href="{{ route('catalog.search', ['q' => trim($q)]) }}"
                           class="kpa-hs__more"
                           wire:click="close">
                            مشاهده همه نتایج ({{ number_format($totalCount) }})
                        </a>
                    @endif
                @endif
            </div>
        </div>
    @endif
</div>
