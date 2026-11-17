@props(['number', 'icon', 'title', 'description', 'chip', 'highlight' => false])

<div class="kph-step {{ $highlight ? 'is-highlight' : '' }}">
    <div class="kph-step-head">
        <span class="kph-step-num">{{ $number }}</span>
        <i class="{{ $icon }}"></i>
    </div>
    <div>
        <h3>{{ $title }}</h3>
        <p>{{ $description }}</p>
    </div>
    <span class="chip">{{ $chip }}</span>
</div>
