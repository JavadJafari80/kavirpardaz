@php
    $variant = $variant ?? 'mega';
    $active = $type === 'hardware'
        ? request()->routeIs('shop.*')
        : (request()->routeIs('pricing') || request()->routeIs('pricing.*') || request()->routeIs('products.*'));
@endphp

@if ($variant === 'mega')
    <div class="kpa-mega" id="{{ $menuId }}" data-mega-type="{{ $type }}">
        <button type="button"
                class="kpa-mh__link kpa-mega-trigger {{ $active ? 'is-active' : '' }}"
                id="{{ $menuId }}Trigger"
                aria-haspopup="true"
                aria-expanded="false"
                aria-controls="{{ $panelId }}">
            {{ $label }}
            <i class="fas fa-chevron-down text-[0.6rem] kpa-mega-caret" aria-hidden="true"></i>
        </button>

        <div class="kpa-mega-panel" id="{{ $panelId }}" role="menu" aria-label="فهرست {{ $label }}">
            <div class="kpa-container kpa-mega-inner">
                @foreach ($groups as $group)
                    @php
                        $megaAccents = ['green', 'gold', 'teal'];
                        $megaAccent = $megaAccents[$loop->index % 3] ?? null;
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
                                        @if (! empty($item['description']))
                                            <span class="kpa-mega-item-desc">{{ \Illuminate\Support\Str::limit($item['description'], 48) }}</span>
                                        @endif
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                @if (empty($groups))
                    <p class="kpa-mega-empty">موردی برای نمایش ثبت نشده است.</p>
                @endif
            </div>
            <div class="kpa-container kpa-mega-footer">
                <a href="{{ $ctaUrl }}" class="kpa-mega-footer__cta">
                    {{ $ctaLabel }}
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
@elseif ($variant === 'mobile')
    <div class="kpa-mega-mobile" data-mega-type="{{ $type }}">
        <button type="button"
                class="kpa-mh__mobile-link kpa-mega-mobile-trigger"
                id="{{ $menuId }}MobileTrigger"
                aria-expanded="false"
                aria-controls="{{ $menuId }}MobilePanel">
            <span>{{ $label }}</span>
            <i class="fas fa-chevron-down text-[0.6rem] opacity-50 kpa-mega-mobile-caret" aria-hidden="true"></i>
        </button>
        <div class="kpa-mega-mobile-panel" id="{{ $menuId }}MobilePanel">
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
                                    <i class="fas fa-arrow-left text-[0.6rem] opacity-40" aria-hidden="true"></i>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <a href="{{ $ctaUrl }}" class="kpa-mega-mobile-item kpa-mega-mobile-item--cta">
                    <span>{{ $ctaLabel }}</span>
                    <i class="fas fa-arrow-left text-[0.6rem] opacity-40" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
@elseif ($variant === 'footer')
    @if (! empty($groups))
        @foreach ($groups as $group)
            @if (! empty($group['items']))
                <li><a href="{{ $group['items'][0]['url'] }}">{{ $group['title'] }}</a></li>
            @endif
        @endforeach
    @endif
@endif
