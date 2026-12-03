@props(['member'])

<div class="kpa-about-org__node">
    <article class="kpa-about-org__card">
        <div class="kpa-about-org__photo">
            @if ($member->photoUrl())
                <img src="{{ $member->photoUrl() }}" alt="{{ $member->name }}" class="kpa-about-org__avatar" width="120" height="120" loading="lazy">
            @else
                <span class="kpa-about-org__avatar kpa-about-org__avatar--empty" aria-hidden="true"><i class="fas fa-user"></i></span>
            @endif
        </div>
        <strong>{{ $member->name }}</strong>
        <span>{{ $member->role_title }}</span>
        @if ($member->department)
            <em>{{ $member->department }}</em>
        @endif
        @if ($member->linkedin_url || $member->telegram_url || $member->instagram_url)
            <div class="kpa-about-org__social">
                @if ($member->linkedin_url)
                    <a href="{{ $member->linkedin_url }}" target="_blank" rel="noopener noreferrer" aria-label="لینکدین {{ $member->name }}"><i class="fab fa-linkedin-in"></i></a>
                @endif
                @if ($member->telegram_url)
                    <a href="{{ $member->telegram_url }}" target="_blank" rel="noopener noreferrer" aria-label="تلگرام {{ $member->name }}"><i class="fab fa-telegram-plane"></i></a>
                @endif
                @if ($member->instagram_url)
                    <a href="{{ $member->instagram_url }}" target="_blank" rel="noopener noreferrer" aria-label="اینستاگرام {{ $member->name }}"><i class="fab fa-instagram"></i></a>
                @endif
            </div>
        @endif
    </article>

    @if ($member->children->isNotEmpty())
        <div class="kpa-about-org__children">
            @foreach ($member->children as $child)
                @include('public.partials.about-org-node', ['member' => $child])
            @endforeach
        </div>
    @endif
</div>
