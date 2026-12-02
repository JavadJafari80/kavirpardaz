@props([
    'items' => [], // [['label' => '', 'url' => null], ...]
])
@if (count($items))
    <nav {{ $attributes->merge(['class' => 'kpa-ui-breadcrumb']) }} aria-label="مسیر صفحه">
        @foreach ($items as $i => $item)
            @if ($i > 0)
                <span class="sep" aria-hidden="true">/</span>
            @endif
            @if (! empty($item['url']))
                <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            @else
                <span class="current">{{ $item['label'] }}</span>
            @endif
        @endforeach
    </nav>
@endif
