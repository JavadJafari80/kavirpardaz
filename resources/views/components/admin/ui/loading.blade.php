<div
    x-data="{ loading: true }"
    x-init="window.addEventListener('load', () => loading = false)"
    x-show="loading"
    class="position-fixed top-0 start-0 w-100 h-100 d-flex justify-content-center align-items-center"
    style="background: rgba(255,255,255,0.6); z-index: 1050;"
>
    <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">در حال بارگذاری...</span>
    </div>
</div>
