@php use App\Helpers\FormatHelper; @endphp
@section('title', 'داشبورد کارت‌های هوشمند | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.nfc.partials.head', [
        'title' => 'داشبورد کارت‌های هوشمند',
        'subtitle' => 'خلاصه کارت‌ها، بازدید و پرداخت‌های NFC',
        'crumb' => 'داشبورد',
        'headerActions' => new \Illuminate\Support\HtmlString(
            '<a href="'.e(route('nfc.admin.cards.create')).'" class="btn-kp-primary btn-kp-sm"><i class="fas fa-plus"></i> کارت جدید</a>'.
            '<a href="'.e(route('nfc.admin.transactions')).'" class="btn-kp-ghost btn-kp-sm">تراکنش‌ها</a>'
        ),
    ])

    @include('livewire.admin.nfc.partials.flash')

    <section class="kp-metrics">
        <article class="kp-metric">
            <header class="kp-metric__head"><span>کارت‌ها</span><span class="kp-metric__icon"><i class="fas fa-id-card"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($cardsTotal) }}</div>
            <footer class="kp-metric__foot">{{ FormatHelper::faNum($cardsActive) }} فعال · {{ FormatHelper::faNum($cardsInactive) }} غیرفعال</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>بازدید امروز</span><span class="kp-metric__icon"><i class="fas fa-eye"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($visitsToday) }}</div>
            <footer class="kp-metric__foot">{{ FormatHelper::faNum($visitsTotal) }} بازدید کل</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>پرداخت موفق</span><span class="kp-metric__icon kp-metric__icon--gold"><i class="fas fa-circle-check"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($paymentsSuccess) }}</div>
            <footer class="kp-metric__foot">{{ FormatHelper::faNum($paymentsPending) }} در انتظار · {{ FormatHelper::faNum($paymentsFailed) }} ناموفق</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>جمع موفق</span><span class="kp-metric__icon kp-metric__icon--gold"><i class="fas fa-sack-dollar"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faMoney($paidSum) }}</div>
            <footer class="kp-metric__foot">امروز {{ FormatHelper::faMoney($paidToday) }} · ماه {{ FormatHelper::faMoney($paidMonth) }}</footer>
        </article>
    </section>

    <div class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-chart-column"></i> روند پرداخت ۷ روز گذشته</div>
                <p class="kp-panel__sub">جمع مبلغ پرداخت‌های موفق به تومان</p>
            </div>
            @if ($smsFailed > 0)
                <a href="{{ route('nfc.admin.transactions') }}" class="btn-kp-ghost btn-kp-sm">{{ FormatHelper::faNum($smsFailed) }} پیامک ناموفق</a>
            @endif
        </header>
        <div class="kp-panel__body">
            <div style="display:flex;align-items:flex-end;gap:8px;height:140px;">
                @php $max = max(1, collect($series)->max('amount')); @endphp
                @foreach ($series as $point)
                    <div style="flex:1;text-align:center;">
                        <div style="height:{{ (int) (($point['amount'] / $max) * 110) }}px;background:var(--kp-green-2, #076E57);border-radius:8px 8px 0 0;"></div>
                        <small class="kp-cell-muted">{{ $point['label'] }}</small>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="kp-panel">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-clock-rotate-left"></i> آخرین تراکنش‌ها</div>
                <p class="kp-panel__sub">جدیدترین پرداخت‌های کارت هوشمند</p>
            </div>
            <a href="{{ route('nfc.admin.transactions') }}" class="btn-kp-ghost btn-kp-sm">
                همه تراکنش‌ها <i class="fas fa-chevron-left" style="font-size:9px;"></i>
            </a>
        </header>

        @if ($recent->isEmpty())
            <div class="kp-mini-empty">
                <i class="far fa-file-lines"></i>
                <span>هنوز تراکنشی ثبت نشده است.</span>
            </div>
        @else
            <div class="kp-table-wrap">
                <table class="table-kp">
                    <thead>
                        <tr>
                            <th>تاریخ</th>
                            <th>کارت</th>
                            <th>پرداخت‌کننده</th>
                            <th>مبلغ</th>
                            <th>وضعیت</th>
                            <th class="kp-col-actions">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $row)
                            @php
                                $badge = match ($row->status) {
                                    'success' => 'badge-kp-success',
                                    'pending', 'awaiting_verification', 'gateway_error' => 'badge-kp-warning',
                                    default => 'badge-kp-danger',
                                };
                            @endphp
                            <tr>
                                <td class="kp-cell-muted">{{ fa_datetime($row->created_at) }}</td>
                                <td>
                                    <div class="kp-cell-title">{{ $row->card_name }}</div>
                                    <span class="kp-cell-sub">{{ $row->owner_name }}</span>
                                </td>
                                <td>
                                    <div class="kp-cell-title">{{ $row->payer_name }}</div>
                                    <span class="kp-cell-sub" dir="ltr">{{ $row->payer_mobile }}</span>
                                </td>
                                <td class="kp-cell-num">{{ FormatHelper::faMoney($row->amount) }}</td>
                                <td><span class="badge-kp {{ $badge }}">{{ $row->statusLabel() }}</span></td>
                                <td class="kp-col-actions">
                                    <div class="kp-row-actions">
                                        <a class="kp-icon-btn kp-icon-btn--view" href="{{ route('nfc.admin.transactions.show', $row->transaction_reference) }}" title="جزئیات" aria-label="جزئیات">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
