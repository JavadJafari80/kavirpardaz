<div>
    <h1>کیف پول</h1>
    <p class="kpa-m-lead">موجودی قابل برداشت و پورسانت‌های ثبت‌شده.</p>

    <div class="kpa-m-grid">
        <div class="kpa-m-card kpa-m-stat">
            <strong dir="ltr">{{ number_format((float) $wallet->available_balance) }}</strong>
            <span>موجودی قابل برداشت</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong dir="ltr">{{ number_format((float) $wallet->held_balance) }}</strong>
            <span>مسدود (رزرو تسویه)</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong dir="ltr">{{ number_format((float) $commissionCredited) }}</strong>
            <span>پورسانت‌های ثبت‌شده</span>
        </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:.5rem">
        <a href="{{ route('marketer.payouts') }}" class="kpa-m-btn">درخواست تسویه</a>
        <a href="{{ route('marketer.transactions') }}" class="kpa-m-btn kpa-m-btn--ghost">تاریخچه تراکنش‌ها</a>
    </div>
</div>