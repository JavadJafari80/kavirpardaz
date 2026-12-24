@php
    $design = $design ?? [];
    $show = fn ($key, $default = true) => (bool) ($design[$key] ?? $default);
    $profileUrl = $profileUrl ?? null;
    $initials = mb_substr(trim((string) ($name ?? '')), 0, 1);
@endphp
<div class="preview-shell intro">
    <div class="avatar">
        @if ($show('show_profile', false) && ! empty($profileUrl))
            <img src="{{ $profileUrl }}" alt="{{ $name }}">
        @elseif ($initials !== '')
            <span class="avatar-fallback">{{ $initials }}</span>
        @else
            @include('nfc::public.partials.icons', ['icon' => 'avatar'])
        @endif
    </div>
    <h1 class="nfc-card__name">{{ $name }}</h1>
    @if ($show('show_job_title') && filled($job))
        <p class="job-title">{{ $job }}</p>
    @endif
    @if ($show('show_company') && filled($company))
        <p class="company">{{ $company }}</p>
    @endif
    @if ($show('show_phone') && filled($phone))
        <p class="job-title" dir="ltr">{{ $phone }}</p>
    @endif
</div>
