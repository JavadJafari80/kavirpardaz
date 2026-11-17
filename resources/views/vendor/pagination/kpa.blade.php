@if ($paginator->hasPages())
    <nav aria-label="صفحه‌بندی">
        <ul class="kpa-pagination-list">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li class="disabled" aria-disabled="true"><span class="kpa-page-btn"><i class="fas fa-chevron-right text-[0.65rem]"></i></span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="صفحه قبل" class="kpa-page-btn"><i class="fas fa-chevron-right text-[0.65rem]"></i></a></li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <li class="disabled" aria-disabled="true"><span class="kpa-page-btn kpa-page-dots">{{ $element }}</span></li>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="active" aria-current="page"><span class="kpa-page-btn">{{ $page }}</span></li>
                        @else
                            <li><a href="{{ $url }}" class="kpa-page-btn">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="صفحه بعد" class="kpa-page-btn"><i class="fas fa-chevron-left text-[0.65rem]"></i></a></li>
            @else
                <li class="disabled" aria-disabled="true"><span class="kpa-page-btn"><i class="fas fa-chevron-left text-[0.65rem]"></i></span></li>
            @endif
        </ul>
    </nav>
@endif

<style>
    .kpa-pagination-list {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.3rem;
        list-style: none;
        margin: 0;
        padding: 0;
        flex-wrap: wrap;
    }

    .kpa-page-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2.2rem;
        height: 2.2rem;
        padding: 0 0.6rem;
        border: 1px solid var(--kpa-border);
        border-radius: var(--kpa-radius-sm);
        background: var(--kpa-surface);
        color: var(--kpa-text);
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        font-variant-numeric: tabular-nums;
        transition: all 0.15s var(--kpa-ease);
    }

    li:not(.disabled) a.kpa-page-btn:hover {
        border-color: var(--kpa-green);
        color: var(--kpa-green);
        background: var(--kpa-green-fog);
    }

    li.active .kpa-page-btn {
        background: var(--kpa-green);
        border-color: var(--kpa-green);
        color: #FFFFFF;
    }

    li.disabled .kpa-page-btn {
        opacity: 0.45;
    }

    .kpa-page-dots {
        border: none;
        background: transparent;
        color: var(--kpa-faint);
    }
</style>
