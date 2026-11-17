<div class="kp-global-search" @keydown.escape.window="$wire.close()">
    <label class="kp-global-search__box">
        <i class="fas fa-magnifying-glass"></i>
        <input type="search"
               class="kp-global-search__input"
               placeholder="جستجوی سفارش، مشتری، محصول…"
               wire:model.live.debounce.350ms="query"
               @focus="$wire.openOnFocus()"
               autocomplete="off">
        <span class="kp-global-search__kbd">Ctrl K</span>
    </label>

    <div class="kp-global-search__panel" wire:show="open">
        @php $groups = $this->results; @endphp
        @if(count($groups) > 0)
            @foreach($groups as $group)
                <div class="kp-search-group">
                    <a href="{{ $group['url'] }}" class="kp-search-group__label">
                        <i class="{{ $group['icon'] }}"></i>
                        <span>{{ $group['label'] }}</span>
                    </a>
                    @foreach($group['items'] as $item)
                        <a href="{{ $item['url'] }}" class="kp-search-item">
                            <span style="min-width:0;">
                                <span class="kp-search-item__title">{{ $item['title'] }}</span>
                                @if($item['sub'])
                                    <span class="kp-search-item__sub" style="display:block;">{{ $item['sub'] }}</span>
                                @endif
                            </span>
                            @if($item['meta'])
                                <span class="kp-search-item__meta">{{ $item['meta'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        @else
            <div class="kp-search-empty">
                <i class="far fa-magnifying-glass"></i>
                @if(mb_strlen(trim($query)) >= 2)
                    نتیجه‌ای برای «{{ trim($query) }}» یافت نشد
                @else
                    برای جستجو حداقل ۲ حرف تایپ کنید
                @endif
            </div>
        @endif
    </div>
</div>

@script
<script>
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            const input = document.querySelector('.kp-global-search__input');
            if (input) { input.focus(); }
        }
    });
</script>
@endscript
