@php use App\Helpers\FormatHelper; @endphp

<div class="kp-dash">
    @include('livewire.admin.consultation.partials.page-header', [
        'title' => 'گزارش‌های مشاوره',
        'subtitle' => 'درآمد، تعداد رزرو، موضوعات و انواع برگزاری پرطرفدار',
    ])

    <section class="kp-metrics">
        <article class="kp-metric">
            <header class="kp-metric__head"><span>درآمد {{ FormatHelper::faNum($months) }} ماه اخیر</span><span class="kp-metric__icon kp-metric__icon--gold"><i class="fas fa-sack-dollar"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faMoneyCompact($totalRevenue) }}</div>
        </article>
        <article class="kp-metric">
            <header class="kp-metric__head"><span>کل رزروهای ثبت‌شده</span><span class="kp-metric__icon"><i class="fas fa-calendar-check"></i></span></header>
            <div class="kp-metric__value">{{ FormatHelper::faNum($totalCount) }}</div>
        </article>
    </section>

    <div class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div class="kp-panel__title"><i class="far fa-chart-bar"></i> روند ماهانه</div>
            <div class="kp-chart-range">
                @foreach([3 => '۳ ماه', 6 => '۶ ماه', 12 => '۱۲ ماه'] as $m => $label)
                    <button type="button" class="{{ $months === $m ? 'is-active' : '' }}" wire:click="$set('months', {{ $m }})">{{ $label }}</button>
                @endforeach
            </div>
        </header>
        <div class="kp-panel__body" style="padding-top:6px;">
            <div style="overflow-x:auto;">
                <table class="kp-today-table">
                    <thead><tr><th>ماه</th><th>رزروها</th><th>برگزارشده</th><th>لغوشده</th><th>درآمد</th></tr></thead>
                    <tbody>
                    @forelse($monthlyRows as $row)
                        <tr>
                            <td style="font-weight:700;">{{ $row['label'] }}</td>
                            <td>{{ FormatHelper::faNum($row['count']) }}</td>
                            <td>{{ FormatHelper::faNum($row['completed']) }}</td>
                            <td>{{ FormatHelper::faNum($row['cancelled']) }}</td>
                            <td><span class="kp-cell-num">{{ FormatHelper::faMoney($row['revenue']) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="kp-mini-empty"><i class="far fa-chart-bar"></i><span>داده‌ای موجود نیست.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="kp-panel">
            <header class="kp-panel__head"><div class="kp-panel__title"><i class="fas fa-fire"></i> موضوعات پرطرفدار</div></header>
            <div class="kp-panel__body" style="padding-top:6px;">
                @forelse($popularTopics as $topic)
                    <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px dashed #EFF2EF;font-size:12px;">
                        <span>{{ $topic->title_snapshot }}</span>
                        <b>{{ FormatHelper::faNum($topic->total) }}</b>
                    </div>
                @empty
                    <div class="kp-mini-empty" style="padding:16px;"><span>هنوز رزروی ثبت نشده است.</span></div>
                @endforelse
            </div>
        </div>

        <div class="kp-panel">
            <header class="kp-panel__head"><div class="kp-panel__title"><i class="fas fa-video"></i> انواع برگزاری</div></header>
            <div class="kp-panel__body" style="padding-top:6px;">
                @forelse($typeRows as $row)
                    <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px dashed #EFF2EF;font-size:12px;">
                        <span>{{ $row->title }} <span style="color:#758078;">({{ FormatHelper::faNum($row->total) }} رزرو)</span></span>
                        <b>{{ FormatHelper::faMoney($row->revenue) }}</b>
                    </div>
                @empty
                    <div class="kp-mini-empty" style="padding:16px;"><span>داده‌ای موجود نیست.</span></div>
                @endforelse
            </div>
        </div>
    </div>
</div>
