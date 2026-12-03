@php use App\Helpers\FormatHelper; @endphp
@section('title', 'داشبورد سخت‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.store.partials.page-head', ['title' => 'داشبورد', 'crumb' => 'داشبورد'])

    <div class="kp-panel" style="margin-bottom:14px;">
        <div class="kp-page-header" style="border-bottom:none;">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-microchip"></i> مدیریت سخت‌افزار</div>
                <h4 class="kp-page-title">داشبورد سخت‌افزار</h4>
                <p class="kp-page-subtitle">خلاصه موجودی، سفارش‌ها و فروش ماژول سخت‌افزار</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('store.products.create') }}" class="btn-kp-primary btn-kp-sm">
                    <i class="fas fa-plus"></i> محصول جدید
                </a>
                <a href="{{ route('store.orders') }}" class="btn-kp-ghost btn-kp-sm">سفارش‌ها</a>
            </div>
        </div>
    </div>

    <section class="kp-metrics">
        <article class="kp-metric">
            <header class="kp-metric__head"><span>محصولات</span><span class="kp-metric__icon"><i class="fas fa-box-open"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($productCount) }}</div>
            <footer class="kp-metric__foot">{{ FormatHelper::faNum($publishedCount) }} منتشرشده</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>کم‌موجود</span><span class="kp-metric__icon kp-metric__icon--gold"><i class="fas fa-triangle-exclamation"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($lowStock) }}</div>
            <footer class="kp-metric__foot">نیاز به تأمین</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>سفارش‌ها</span><span class="kp-metric__icon"><i class="fas fa-receipt"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($orderCount) }}</div>
            <footer class="kp-metric__foot">کل سفارش‌های سخت‌افزار</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>فروش پرداخت‌شده</span><span class="kp-metric__icon kp-metric__icon--gold"><i class="fas fa-sack-dollar"></i></span></header>
            <div class="kp-metric__value">{{ number_format((float) $paidTotal) }}</div>
            <footer class="kp-metric__foot">{{ FormatHelper::faNum($pendingReviews) }} نظر در انتظار</footer>
        </article>
    </section>

    <div class="kp-panel">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-clock-rotate-left"></i> آخرین سفارش‌ها</div>
                <p class="kp-panel__sub">جدیدترین سفارش‌های ثبت‌شده در سخت‌افزار</p>
            </div>
            <a href="{{ route('store.orders') }}" class="btn-kp-ghost btn-kp-sm">
                همه سفارش‌ها <i class="fas fa-chevron-left" style="font-size:9px;"></i>
            </a>
        </header>

        @if ($recentOrders->isEmpty())
            <div class="kp-mini-empty">
                <i class="far fa-file-lines"></i>
                <span>هنوز سفارشی ثبت نشده است.</span>
            </div>
        @else
            <div class="kp-table-wrap">
                <table class="table-kp">
                    <thead>
                        <tr>
                            <th>شماره</th>
                            <th>خریدار</th>
                            <th>مبلغ</th>
                            <th>پرداخت</th>
                            <th>وضعیت</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentOrders as $o)
                            <tr>
                                <td><a class="kp-order-link" href="{{ route('store.orders') }}">{{ $o->order_number }}</a></td>
                                <td style="font-weight:600;">{{ $o->buyer_name }}</td>
                                <td>{{ number_format((float) $o->total_amount) }}</td>
                                <td><span class="badge-kp {{ $o->payment_status === 'paid' ? 'badge-kp-success' : 'badge-kp-warning' }}">{{ $o->payment_status }}</span></td>
                                <td><span class="badge-kp badge-kp-neutral">{{ $o->status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
