@php use App\Helpers\FormatHelper; @endphp
<div class="kp-dash">
    @section('title', 'داشبورد آموزش')
    @include('education::admin.partials.page-header', [
        'title' => 'مدیریت آموزش‌ها',
        'subtitle' => 'خلاصه دوره‌ها، ویدیوها و فروش آموزش‌های ویدیویی',
        'actions' => '<a class="btn-kp-primary btn-kp-sm" href="'.e(route('admin.education.courses')).'"><i class="fas fa-book"></i> دوره‌ها</a>',
    ])

    <section class="kp-metrics">
        <article class="kp-metric">
            <header class="kp-metric__head"><span>دوره‌ها</span><span class="kp-metric__icon"><i class="fas fa-book"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($stats['courses']) }}</div>
            <footer class="kp-metric__foot">{{ FormatHelper::faNum($stats['modules']) }} ماژول · {{ FormatHelper::faNum($stats['chapters']) }} فصل</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>ویدیوها</span><span class="kp-metric__icon"><i class="fas fa-video"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($stats['videos']) }}</div>
            <footer class="kp-metric__foot">{{ FormatHelper::faNum($stats['learners']) }} کاربر دارای دسترسی</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>فروش آموزش</span><span class="kp-metric__icon"><i class="fas fa-receipt"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($stats['sales']) }}</div>
            <footer class="kp-metric__foot">سفارش پرداخت‌شده</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>درآمد این ماه</span><span class="kp-metric__icon kp-metric__icon--gold"><i class="fas fa-sack-dollar"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faMoneyCompact($stats['month']) }}</div>
            <footer class="kp-metric__foot">امروز {{ FormatHelper::faMoneyCompact($stats['today']) }} · کل {{ FormatHelper::faMoneyCompact($stats['revenue']) }}</footer>
        </article>
    </section>

    <div class="kp-panel">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-receipt"></i> آخرین خریدهای آموزش</div>
                <p class="kp-panel__sub">جدیدترین سفارش‌های ثبت‌شده برای آموزش</p>
            </div>
            <a href="{{ route('admin.education.reports') }}" class="btn-kp-ghost btn-kp-sm">گزارش فروش <i class="fas fa-chevron-left" style="font-size:9px;"></i></a>
        </header>
        @if ($stats['recent_orders']->isEmpty())
            <div class="kp-mini-empty">
                <i class="far fa-file-lines"></i>
                <span>خرید آموزشی ثبت نشده است.</span>
            </div>
        @else
            <div style="overflow-x:auto;">
                <table class="kp-today-table">
                    <thead>
                        <tr><th>سفارش</th><th>خریدار</th><th>موضوع</th><th>مبلغ</th><th>پرداخت</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($stats['recent_orders'] as $order)
                            @php
                                $badge = match ($order->payment_status) {
                                    'paid' => 'badge-kp-success',
                                    'failed', 'refunded' => 'badge-kp-neutral',
                                    default => 'badge-kp-warning',
                                };
                            @endphp
                            <tr>
                                <td><span class="kp-order-link">{{ $order->order_number }}</span></td>
                                <td><span style="font-weight:600;">{{ $order->buyer_name }}</span></td>
                                <td><span class="kp-product-cell-dash">{{ $order->snapshot['title'] ?? '—' }}</span></td>
                                <td><span class="kp-cell-num">{{ FormatHelper::faMoney($order->total_amount) }}</span></td>
                                <td><span class="badge-kp {{ $badge }}">{{ $order->paymentStatusLabel() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
