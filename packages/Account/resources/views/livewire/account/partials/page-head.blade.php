@php use App\Helpers\FormatHelper; @endphp

<div class="acc-card acc-page-head">
    <div>
        <h1 class="acc-page-title">{{ $title }}</h1>
        <p class="acc-page-sub">{{ $subtitle }}</p>
    </div>
    @isset($actions)
        <div class="acc-page-actions">{!! $actions !!}</div>
    @endisset
</div>

@if (session()->has('account_success'))
    <div class="acc-alert acc-alert--success"><i class="fas fa-circle-check"></i> {{ session('account_success') }}</div>
@endif
@if (session()->has('account_error'))
    <div class="acc-alert acc-alert--error"><i class="fas fa-circle-exclamation"></i> {{ session('account_error') }}</div>
@endif