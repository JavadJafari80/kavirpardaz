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

<style>
    .acc-card { background:#fff; border:1px solid #E6EBE7; border-radius:14px; overflow:hidden; }
    .acc-page-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:16px 20px 14px; margin-bottom:14px; flex-wrap:wrap; }
    .acc-page-title { font-size:17px; font-weight:800; margin:0; color:#202923; }
    .acc-page-sub { font-size:12px; color:#758078; margin:5px 0 0; }
    .acc-page-actions { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
    .acc-alert { display:flex; align-items:center; gap:9px; border-radius:11px; padding:11px 15px; font-size:12.5px; margin-bottom:12px; }
    .acc-alert--success { background:#EAF5EF; color:#267152; border:1px solid #CFE7D9; }
    .acc-alert--error { background:#FAE9E7; color:#AD443C; border:1px solid #F0CFCB; }
    .acc-empty { display:flex; flex-direction:column; align-items:center; gap:9px; padding:34px 18px; text-align:center; color:#758078; font-size:12.5px; }
    .acc-empty i { font-size:24px; color:#C9D3CC; }
    .acc-btn { display:inline-flex; align-items:center; gap:7px; border-radius:10px; padding:9px 16px; font-size:12px; font-weight:700; cursor:pointer; border:none; text-decoration:none; font-family:inherit; transition:all .15s ease; }
    .acc-btn--primary { background:#1D5948; color:#fff; }
    .acc-btn--primary:hover { background:#123D32; color:#fff; }
    .acc-btn--gold { background:#C8A24A; color:#fff; }
    .acc-btn--gold:hover { background:#B08F3E; color:#fff; }
    .acc-btn--ghost { background:#fff; border:1px solid #E6EBE7; color:#202923; }
    .acc-btn--ghost:hover { border-color:#1D5948; color:#1D5948; }
    .acc-badge { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:99px; font-size:10.5px; font-weight:700; }
    .acc-badge--success { background:#EAF5EF; color:#267152; }
    .acc-badge--warning { background:#FAF0DF; color:#9A651D; }
    .acc-badge--danger { background:#FAE9E7; color:#AD443C; }
    .acc-badge--info { background:#E8F1EE; color:#245F4F; }
    .acc-badge--neutral { background:#EEF0EF; color:#6E7972; }
    .acc-badge--gold { background:#F6F0E0; color:#92701F; }
    .acc-table { width:100%; border-collapse:collapse; }
    .acc-table th { text-align:right; padding:9px 14px; font-size:10.5px; font-weight:700; color:#758078; background:#FAFBF9; border-top:1px solid #E6EBE7; border-bottom:1px solid #E6EBE7; white-space:nowrap; }
    .acc-table td { text-align:right; padding:11px 14px; font-size:12.5px; border-bottom:1px solid #EFF2EF; vertical-align:middle; }
    .acc-table tbody tr:last-child td { border-bottom:none; }
    .acc-table tbody tr:hover { background:#F7F8F5; }
    .acc-num { font-variant-numeric:tabular-nums; font-weight:700; }
    .acc-link { color:#1D5948; font-weight:700; text-decoration:none; }
    .acc-link:hover { text-decoration:underline; color:#123D32; }
    .acc-icon-btn { display:inline-grid; place-items:center; width:30px; height:30px; border-radius:8px; background:#EDF3F0; color:#245F4F; border:none; cursor:pointer; font-size:11px; text-decoration:none; }
    .acc-icon-btn:hover { background:#DCE9E3; }
    .acc-field label { display:block; font-size:11.5px; font-weight:700; margin-bottom:6px; }
    .acc-field .req { color:#B84B42; }
    .acc-input { width:100%; border:1px solid #E6EBE7; border-radius:9px; padding:9px 13px; font-size:12.5px; font-family:inherit; background:#FAFBFA; outline:none; text-align:right; direction:rtl; transition:border-color .15s, box-shadow .15s; }
    .acc-input:focus { border-color:#1D5948; box-shadow:0 0 0 3px rgba(29,89,72,.1); background:#fff; }
    .acc-error-text { color:#B84B42; font-size:11px; margin-top:5px; }
    @media (max-width: 767px) {
        .acc-table-wrap { overflow-x:auto; }
        .acc-table th, .acc-table td { padding:8px 10px; font-size:11.5px; }
    }
</style>
