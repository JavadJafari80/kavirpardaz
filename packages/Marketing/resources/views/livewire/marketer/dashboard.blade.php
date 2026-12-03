<div class="kpa-m-page">
    <div class="kpa-m-head">
        <div>
            <h1>داشبورد</h1>
            <p class="kpa-m-lead">خلاصه مشتریان، سفارش‌ها و مبالغ ثبت‌شده در حساب شما.</p>
        </div>
        <div class="kpa-m-head__actions">
            <a href="{{ route('marketer.customers', ['open' => 1]) }}" class="kpa-m-btn">ثبت مذاکره</a>
        </div>
    </div>

    <div class="kpa-m-grid">
        <div class="kpa-m-card kpa-m-stat">
            <strong>{{ number_format($stats['customers_total']) }}</strong>
            <span>مشتریان معرفی‌شده</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong>{{ number_format($stats['customers_negotiating']) }}</strong>
            <span>در حال مذاکره</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong>{{ number_format($stats['orders_total']) }}</strong>
            <span>سفارش‌ها</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong>{{ number_format($stats['orders_approved']) }}</strong>
            <span>سفارش‌های تأییدشده</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong>{{ number_format($stats['orders_pending_review']) }}</strong>
            <span>در انتظار بررسی</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong dir="ltr">{{ number_format((float) $stats['commission_credited']) }}</strong>
            <span>پورسانت ثبت‌شده (تومان)</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong dir="ltr">{{ number_format((float) $stats['wallet_available']) }}</strong>
            <span>موجودی قابل برداشت (تومان)</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong dir="ltr">{{ number_format((float) $stats['payouts_paid_total']) }}</strong>
            <span>تسویه پرداخت‌شده (تومان)</span>
        </div>
        <div class="kpa-m-card kpa-m-stat">
            <strong>{{ number_format($stats['payouts_pending']) }}</strong>
            <span>درخواست تسویه باز</span>
        </div>
    </div>

    <div class="kpa-m-card">
        <div class="kpa-m-section-head">
            <h2>آخرین سفارش‌ها</h2>
            <a href="{{ route('marketer.orders') }}" class="kpa-m-btn kpa-m-btn--ghost">همه سفارش‌ها</a>
        </div>
        @if ($recentOrders->isEmpty())
            <p class="kpa-m-empty">هنوز سفارشی ثبت نشده است. از مذاکره‌ها یک سفارش بسازید.</p>
        @else
            <table class="kpa-m-table">
                <thead>
                    <tr>
                        <th>شماره</th>
                        <th>مذاکره</th>
                        <th>محصول</th>
                        <th>وضعیت</th>
                        <th>مبلغ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentOrders as $order)
                        <tr>
                            <td data-label="شماره"><a href="{{ route('marketer.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                            <td data-label="مذاکره">{{ $order->customer?->full_name }}</td>
                            <td data-label="محصول">{{ $order->product?->name }}</td>
                            <td data-label="وضعیت"><span class="kpa-m-badge">{{ $order->statusLabel() }}</span></td>
                            <td data-label="مبلغ" dir="ltr">{{ number_format((float) $order->final_amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
