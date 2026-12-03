<div class="kp-panel" style="margin-bottom:14px;">
    <div class="kp-page-header" style="border-bottom:none;">
        <div>
            <h4 class="kp-page-title">{{ $title }}</h4>
            <p class="kp-page-subtitle">{{ $subtitle }}</p>
        </div>
        @isset($actions)
            {!! $actions !!}
        @endisset
    </div>
</div>

@if (session()->has('success'))
    <div class="kp-flash-item success" style="margin-bottom:12px;">{{ session('success') }}</div>
@endif
@if (session()->has('error'))
    <div class="kp-flash-item error" style="margin-bottom:12px;">{{ session('error') }}</div>
@endif
