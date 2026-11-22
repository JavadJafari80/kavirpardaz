@extends('layouts.public')

@section('title_suffix', ' - پیش‌فاکتور '.$quote->quote_number)

@section('content')
<div class="kpa-container kpa-section">
    <div class="kpa-pq" dir="rtl">
        <style>
            .kpa-pq {
                max-width: 860px;
                margin: 0 auto;
                font-family: var(--kpa-font, 'Vazirmatn', sans-serif);
            }
            .kpa-pq-card {
                background: #fff;
                border: 1px solid var(--kpa-border, #E5E9E4);
                border-radius: 1rem;
                overflow: hidden;
                margin-bottom: 1rem;
            }
            .kpa-pq-head {
                padding: 1.6rem 1.4rem 1.2rem;
                text-align: center;
                background: linear-gradient(135deg, #123D32, #1D5948);
                color: #fff;
            }
            .kpa-pq-head img { max-height: 56px; margin-bottom: .75rem; }
            .kpa-pq-head h1 { font-size: 1.15rem; font-weight: 800; margin: 0 0 .35rem; }
            .kpa-pq-head p { margin: 0; opacity: .9; font-size: .85rem; }
            .kpa-pq-body { padding: 1.2rem 1.4rem; }
            .kpa-pq-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: .75rem 1rem;
            }
            @media (max-width: 640px) {
                .kpa-pq-grid { grid-template-columns: 1fr; }
            }
            .kpa-pq-label { display:block; font-size:.72rem; color:#758078; margin-bottom:.15rem; }
            .kpa-pq-value { font-size:.92rem; font-weight:600; color:#1f2933; }
            .kpa-pq table { width:100%; border-collapse: collapse; }
            .kpa-pq th, .kpa-pq td {
                padding: .7rem .55rem;
                border-bottom: 1px solid #eef2ef;
                text-align: right;
                font-size: .85rem;
            }
            .kpa-pq th { color:#758078; font-weight:600; background:#f7faf8; }
            .kpa-pq-totals .row {
                display:flex; justify-content:space-between; gap:1rem;
                padding: .35rem 0; font-size: .9rem;
            }
            .kpa-pq-totals .row.final {
                border-top: 1px solid #e5e9e4;
                margin-top: .55rem; padding-top: .7rem;
                font-size: 1.05rem; font-weight: 800; color: #123D32;
            }
            .kpa-pq-actions {
                display:flex; flex-wrap:wrap; gap:.65rem; justify-content:center;
                margin-top: 1.1rem;
            }
            .kpa-pq-alert {
                border-radius: .85rem;
                padding: .85rem 1rem;
                margin-bottom: 1rem;
                font-size: .85rem;
            }
            .kpa-pq-alert.warn { background:#fff7ed; color:#9a3412; border:1px solid #fed7aa; }
            .kpa-pq-alert.err { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
        </style>

        <div class="kpa-pq-card">
            <div class="kpa-pq-head">
                <img src="{{ \App\Helpers\SettingsHelper::getLogoUrl('main') }}" alt="logo">
                <h1>پیش‌فاکتور نرم‌افزار</h1>
                <p>{{ \App\Helpers\SettingsHelper::get('site_title', 'کویر پرداز ارگ') }}</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="kpa-pq-alert err">
                @foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach
            </div>
        @endif

        @php $inactive = ! $payable && $quote->status !== \App\Models\Quote::STATUS_CONVERTED; @endphp
        @if ($inactive)
            <div class="kpa-pq-alert warn">این پیش‌فاکتور منقضی، باطل یا غیرقابل پرداخت است.</div>
        @endif

        <div class="kpa-pq-card">
            <div class="kpa-pq-body">
                <div class="kpa-pq-grid">
                    <div><span class="kpa-pq-label">شماره</span><span class="kpa-pq-value">{{ $quote->quote_number }}</span></div>
                    <div><span class="kpa-pq-label">وضعیت</span><span class="kpa-pq-value">{{ $quote->displayStatus() }}</span></div>
                    <div><span class="kpa-pq-label">تاریخ صدور</span><span class="kpa-pq-value">{{ optional($quote->issued_at ?? $quote->created_at)->format('Y/m/d') }}</span></div>
                    <div><span class="kpa-pq-label">اعتبار تا</span><span class="kpa-pq-value">{{ optional($quote->valid_until)->format('Y/m/d') ?: '—' }}</span></div>
                    <div><span class="kpa-pq-label">مشتری</span><span class="kpa-pq-value">{{ $quote->customer_name }}</span></div>
                    <div><span class="kpa-pq-label">شرکت</span><span class="kpa-pq-value">{{ $quote->customer_company ?: '—' }}</span></div>
                    <div><span class="kpa-pq-label">نرم‌افزار</span><span class="kpa-pq-value">{{ $quote->softwareFamilyLabel() }}</span></div>
                </div>
                @if ($quote->customer_notes)
                    <div style="margin-top:1rem;padding-top:.85rem;border-top:1px solid #eef2ef;color:#44504a;font-size:.9rem;line-height:1.8;">
                        {{ $quote->customer_notes }}
                    </div>
                @endif
            </div>
        </div>

        <div class="kpa-pq-card">
            <div class="table-responsive">
                <table>
                    <thead>
                    <tr>
                        <th>شرح</th>
                        <th>تعداد</th>
                        <th>فی</th>
                        <th>جمع</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($quote->items as $item)
                        <tr>
                            <td>{{ $item->product_name_snapshot }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ number_format((float) $item->unit_price) }}</td>
                            <td>{{ number_format((float) $item->line_total) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="kpa-pq-card">
            <div class="kpa-pq-body kpa-pq-totals">
                <div class="row"><span>جمع</span><span>{{ number_format((float) $quote->subtotal) }}</span></div>
                <div class="row"><span>تخفیف</span><span>{{ number_format((float) $quote->discount_amount) }}</span></div>
                <div class="row"><span>مالیات و عوارض</span><span>{{ number_format((float) $quote->tax_amount) }}</span></div>
                <div class="row final"><span>مبلغ نهایی</span><span>{{ number_format((float) $quote->total_amount) }} ریال</span></div>
            </div>
        </div>

        <div class="kpa-pq-actions">
            <a class="kpa-btn kpa-btn--outline" href="{{ route('phone-quote.pdf', ['token' => $token]) }}">دانلود PDF</a>
            @if ($payable)
                <form method="POST" action="{{ route('phone-quote.pay', ['token' => $token]) }}">
                    @csrf
                    <button type="submit" class="kpa-btn kpa-btn--primary">تأیید و پرداخت آنلاین</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
