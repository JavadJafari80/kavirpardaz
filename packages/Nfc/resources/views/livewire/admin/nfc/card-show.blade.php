@php use App\Helpers\FormatHelper; @endphp
@section('title', 'گزارش کارت | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.nfc.partials.head', [
        'title' => 'گزارش '.$card->admin_title,
        'subtitle' => $card->code.' · '.$card->fullName(),
        'crumb' => 'گزارش کارت',
        'headerActions' => new \Illuminate\Support\HtmlString(
            '<a href="'.e($card->publicUrl()).'" target="_blank" rel="noopener" class="btn-kp-ghost btn-kp-sm">باز کردن کارت</a>'.
            '<a href="'.e(route('nfc.qr.download', $card->slug)).'" class="btn-kp-ghost btn-kp-sm">دانلود QR</a>'.
            '<a href="'.e(route('nfc.admin.cards.edit', $card)).'" class="btn-kp-primary btn-kp-sm">ویرایش کارت</a>'
        ),
    ])

    @include('livewire.admin.nfc.partials.flash')

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden mb-3">
        <div class="p-4 grid grid-cols-1 gap-3 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-kp-text-500">از تاریخ</label>
                <x-jalali-picker class="w-full input-kp" wire:model.live="from" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-kp-text-500">تا تاریخ</label>
                <x-jalali-picker class="w-full input-kp" wire:model.live="to" />
            </div>
        </div>
    </div>

    <section class="kp-metrics">
        <article class="kp-metric">
            <header class="kp-metric__head"><span>بازدید</span><span class="kp-metric__icon"><i class="fas fa-eye"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($visits) }}</div>
            <footer class="kp-metric__foot">آخرین بازدید: {{ $card->last_visited_at ? fa_datetime($card->last_visited_at) : '—' }}</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>تعامل</span><span class="kp-metric__icon"><i class="fas fa-hand-pointer"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum(($events['call'] ?? 0) + ($events['whatsapp'] ?? 0) + ($events['save_contact'] ?? 0) + ($events['share'] ?? 0)) }}</div>
            <footer class="kp-metric__foot">تماس {{ FormatHelper::faNum($events['call'] ?? 0) }} · واتساپ {{ FormatHelper::faNum($events['whatsapp'] ?? 0) }}</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>پرداخت موفق</span><span class="kp-metric__icon kp-metric__icon--gold"><i class="fas fa-circle-check"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($successCount) }}</div>
            <footer class="kp-metric__foot">شروع پرداخت {{ FormatHelper::faNum($paymentStarts) }}</footer>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>جمع موفق</span><span class="kp-metric__icon kp-metric__icon--gold"><i class="fas fa-sack-dollar"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faMoney($successSum) }}</div>
            <footer class="kp-metric__foot">آخرین پرداخت: {{ $lastPayment?->paid_at ? fa_datetime($lastPayment->paid_at) : '—' }}</footer>
        </article>
    </section>

    <div class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-chart-column"></i> روند پرداخت ۷ روز گذشته</div>
            </div>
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
                <div class="kp-panel__title"><i class="fas fa-receipt"></i> تراکنش‌های این کارت</div>
            </div>
        </header>
        @if ($transactions->isEmpty())
            <div class="kp-mini-empty">
                <i class="far fa-file-lines"></i>
                <span>در این بازه تراکنشی ثبت نشده است.</span>
            </div>
        @else
            <div class="kp-table-wrap">
                <table class="table-kp">
                    <thead>
                        <tr>
                            <th>پرداخت‌کننده</th>
                            <th>مبلغ</th>
                            <th>وضعیت</th>
                            <th>پیگیری</th>
                            <th>تاریخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $row)
                            <tr>
                                <td>
                                    <div class="kp-cell-title">{{ $row->payer_name }}</div>
                                    <span class="kp-cell-sub" dir="ltr">{{ $row->payer_mobile }}</span>
                                </td>
                                <td class="kp-cell-num">{{ FormatHelper::faMoney($row->amount) }}</td>
                                <td><span class="badge-kp {{ $row->status === 'success' ? 'badge-kp-success' : 'badge-kp-warning' }}">{{ $row->statusLabel() }}</span></td>
                                <td class="kp-cell-muted">{{ $row->tracking_code ?: '—' }}</td>
                                <td class="kp-cell-muted">{{ fa_datetime($row->paid_at ?: $row->created_at) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
