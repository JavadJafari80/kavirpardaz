@php
    $variant = $variant ?? 'mega';
@endphp

@if ($variant === 'mega')
    {{-- Desktop mega menu: a full-width panel drops below the sticky header --}}
    <div class="kpa-mega" id="kpaMega">
        <button type="button"
                class="kpa-nav-link {{ request()->routeIs('products.price') ? 'is-active' : '' }}"
                id="kpaMegaTrigger"
                aria-haspopup="true"
                aria-expanded="false"
                aria-controls="kpaMegaPanel">
            نرم‌افزار
            <i class="fas fa-angle-down text-[0.6rem] kpa-mega-caret"></i>
        </button>

        <div class="kpa-mega-panel" id="kpaMegaPanel" role="menu" aria-label="فهرست نرم‌افزار">
            <div class="kpa-container kpa-mega-inner">
                @foreach ($groups as $group)
                    @php
                        $megaAccents = ['green', 'gold', 'teal'];
                        $megaAccent = $megaAccents[$loop->index] ?? null;
                    @endphp
                    <div class="kpa-mega-group {{ count($group['items']) > 5 ? 'is-wide' : '' }} {{ $megaAccent ? 'is-accent-'.$megaAccent : '' }}">
                        <div class="kpa-mega-group-head">
                            <span class="kpa-mega-group-icon"><i class="{{ $group['icon'] }}"></i></span>
                            <span class="kpa-mega-group-title">{{ $group['title'] }}</span>
                            <span class="kpa-mega-group-count">{{ count($group['items']) }}</span>
                        </div>
                        <div class="kpa-mega-items {{ count($group['items']) > 5 ? 'is-two-col' : '' }}">
                            @foreach ($group['items'] as $item)
                                <a href="{{ $item['url'] }}" class="kpa-mega-item" role="menuitem">
                                    <span class="kpa-mega-item-dot"></span>
                                    <span class="kpa-mega-item-text">
                                        <span class="kpa-mega-item-label">{{ $item['label'] }}</span>
                                        @if ($item['description'])
                                            <span class="kpa-mega-item-desc">{{ \Illuminate\Support\Str::limit($item['description'], 48) }}</span>
                                        @endif
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                @if (empty($groups))
                    <p class="kpa-mega-empty">محصولی برای نمایش ثبت نشده است.</p>
                @endif
            </div>
        </div>
    </div>
@elseif ($variant === 'mobile')
    {{-- Mobile: a touch-friendly accordion inside the burger menu --}}
    <div class="kpa-mega-mobile">
        <button type="button"
                class="kpa-mobile-link kpa-mega-mobile-trigger"
                id="kpaMegaMobileTrigger"
                aria-expanded="false"
                aria-controls="kpaMegaMobilePanel">
            <span>نرم‌افزار</span>
            <i class="fas fa-chevron-down text-[0.6rem] opacity-50 kpa-mega-mobile-caret"></i>
        </button>
        <div class="kpa-mega-mobile-panel" id="kpaMegaMobilePanel">
            <div class="kpa-mega-mobile-body">
                @foreach ($groups as $group)
                    <div class="kpa-mega-mobile-group">
                        <p class="kpa-mega-mobile-group-title">
                            <i class="{{ $group['icon'] }}"></i> {{ $group['title'] }}
                        </p>
                        <div class="kpa-mega-mobile-items">
                            @foreach ($group['items'] as $item)
                                <a href="{{ $item['url'] }}" class="kpa-mega-mobile-item">
                                    <span>{{ $item['label'] }}</span>
                                    <i class="fas fa-arrow-left text-[0.6rem] opacity-40"></i>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@elseif ($variant === 'footer')
    {{-- Footer: group titles link to the first calculator of each group --}}
    @if (! empty($groups))
        @foreach ($groups as $group)
            @if (! empty($group['items']))
                <li><a href="{{ $group['items'][0]['url'] }}">{{ $group['title'] }}</a></li>
            @endif
        @endforeach
    @endif
@endif
