@php
    $sort = $sort ?? 'newest';
    $sortOptions = $sortOptions ?? [
        'newest' => 'جدیدترین',
        'price_asc' => 'ارزان‌ترین',
        'price_desc' => 'گران‌ترین',
        'popular' => 'پرفروش',
    ];
@endphp
<div class="kps-sort" x-data="{ open: false }" @keydown.escape.window="open = false">
    <button
        type="button"
        class="kps-sort__btn"
        @click="open = !open"
        :aria-expanded="open.toString()"
        aria-haspopup="menu"
        aria-label="مرتب‌سازی محصولات"
        title="مرتب‌سازی"
    >
        <i class="fas fa-arrow-down-short-wide" aria-hidden="true"></i>
    </button>
    <div
        class="kps-sort__menu"
        x-cloak
        x-show="open"
        x-transition.origin.top.left
        @click.outside="open = false"
        role="menu"
        aria-label="گزینه‌های مرتب‌سازی"
    >
        @foreach ($sortOptions as $value => $label)
            <button
                type="button"
                class="kps-sort__item {{ $sort === $value ? 'is-active' : '' }}"
                role="menuitem"
                wire:click="$set('sort', '{{ $value }}')"
                @click="open = false"
            >
                <span>{{ $label }}</span>
                @if ($sort === $value)
                    <i class="fas fa-check" aria-hidden="true"></i>
                @endif
            </button>
        @endforeach
    </div>
</div>
