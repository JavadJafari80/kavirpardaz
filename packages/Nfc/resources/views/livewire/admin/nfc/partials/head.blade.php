@php
    $title = $title ?? '';
    $subtitle = $subtitle ?? null;
    $crumb = $crumb ?? $title;
@endphp

@include('livewire.admin.nfc.partials.page-head', ['title' => $title, 'crumb' => $crumb])

<div class="kp-panel" style="margin-bottom:14px;">
    <div class="kp-page-header" style="border-bottom:none;">
        <div>
            <div class="kp-store-eyebrow"><i class="fas fa-id-card"></i> کارت‌های هوشمند NFC</div>
            <h4 class="kp-page-title">{{ $title }}</h4>
            @if ($subtitle)
                <p class="kp-page-subtitle">{{ $subtitle }}</p>
            @endif
        </div>
        @if (! empty($headerActions))
            <div class="d-flex gap-2 flex-wrap">{{ $headerActions }}</div>
        @endif
    </div>
</div>
