@php use App\Helpers\FormatHelper; @endphp

<div class="kp-dash">
    @include('livewire.admin.consultation.partials.page-header', ['title' => 'داشبورد مشاوره‌ها', 'subtitle' => 'خلاصه رزروها، جلسات و درآمد ماژول مشاوره'])

    <section class="kp-metrics">
        <article class="kp-metric">
            <header class="kp-metric__head"><span>رزروهای امروز</span><span class="kp-metric__icon"><i class="fas fa-calendar-day"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($stats['today']) }}</div>
            <footer class="kp-metric__foot">جلسات ثبت‌شده برای امروز</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>جلسات آینده قطعی</span><span class="kp-metric__icon"><i class="fas fa-clock"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($stats['upcoming']) }}</div>
            <footer class="kp-metric__foot">از این لحظه به بعد</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>در انتظار پرداخت</span><span class="kp-metric__icon kp-metric__icon--gold"><i class="fas fa-hourglass-half"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($stats['pending_payment']) }}</div>
            <footer class="kp-metric__foot">رزروهای موقت</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>درآمد این ماه</span><span class="kp-metric__icon kp-metric__icon--gold"><i class="fas fa-sack-dollar"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faMoneyCompact($stats['revenue_month']) }}</div>
            <footer class="kp-metric__foot">{{ FormatHelper::faNum($stats['completed']) }} جلسه برگزارشده · {{ FormatHelper::faNum($stats['cancelled']) }} لغوشده</footer>
        </article>
    </section>

    <div class="kp-panel">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-calendar-check"></i> جلسات پیش‌رو</div>
                <p class="kp-panel__sub">نزدیک‌ترین جلسات قطعی و در انتظار پرداخت</p>
            </div>
            <a href="{{ route('consultation.admin.reservations') }}" class="btn-kp-ghost btn-kp-sm">
                همه رزروها <i class="fas fa-chevron-left" style="font-size:9px;"></i>
            </a>
        </header>

        @if($upcoming->isEmpty())
            <div class="kp-mini-empty">
                <i class="far fa-calendar"></i>
                <span>جلسه پیش‌رویی وجود ندارد.</span>
            </div>
        @else
            <div style="overflow-x:auto;">
                <table class="kp-today-table">
                    <thead>
                    <tr><th>شماره رزرو</th><th>مشتری</th><th>موضوعات</th><th>نوع</th><th>زمان</th><th>وضعیت</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach($upcoming as $reservation)
                        @php
                            $badgeMap = [
                                'pending_payment' => ['badge-kp-warning', 'در انتظار پرداخت'],
                                'confirmed' => ['badge-kp-success', 'قطعی‌شده'],
                            ];
                            [$cls, $label] = $badgeMap[$reservation->status] ?? ['badge-kp-neutral', $reservation->status];
                        @endphp
                        <tr>
                            <td><a href="{{ route('consultation.admin.reservations.show', $reservation) }}" class="kp-order-link">{{ $reservation->reservation_number }}</a></td>
                            <td><span style="font-weight:600;">{{ $reservation->fullName() }}</span></td>
                            <td><span class="kp-product-cell-dash">{{ $reservation->topics->pluck('title_snapshot')->implode('، ') }}</span></td>
                            <td>{{ $reservation->meetingType?->title ?? '—' }}</td>
                            <td style="white-space:nowrap;">{{ FormatHelper::faDate($reservation->starts_at) }} — {{ FormatHelper::faNum($reservation->starts_at->format('H:i')) }}</td>
                            <td><span class="badge-kp {{ $cls }}">{{ $label }}</span></td>
                            <td>
                                <a href="{{ route('consultation.admin.reservations.show', $reservation) }}" class="kp-icon-btn kp-icon-btn--toggle" title="جزئیات">
                                    <i class="far fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
