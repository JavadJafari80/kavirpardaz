@extends('layouts.public')

@section('title_suffix', ' - پیش‌فاکتور '.$quote->quote_number)

@section('content')
<div class="kpa-page">
    <x-public.ui.page-hero
        eyebrow="پیش‌فاکتور رسمی"
        title="پیش‌فاکتور نرم‌افزار"
        :lead="\Packages\Settings\Helpers\SettingsHelper::get('site_title', 'کویر پرداز ارگ')"
    />

    <div class="kpa-page-wrap pb-16">
        <x-public.ui.breadcrumb :items="[
            ['label' => 'صفحه اصلی', 'url' => route('home')],
            ['label' => 'پیش‌فاکتور '.$quote->quote_number],
        ]" />

        <div class="kpa-pq max-w-[860px] mx-auto" dir="rtl">
            <style>
                .kpa-pq {
                    font-family: var(--kpa-font, 'SG Kara', sans-serif);
                }
                .kpa-pq-brand {
                    text-align: center;
                    padding: 1.5rem 1.25rem 1.25rem;
                    background: linear-gradient(135deg, #042530, #076E57);
                    color: #fff;
                }
                .kpa-pq-brand img { max-height: 56px; margin-bottom: .75rem; }
                .kpa-pq-brand p { margin: 0; opacity: .9; font-size: .85rem; }
                .kpa-pq-body { padding: 1.2rem 1.4rem; }
                .kpa-pq-grid {
                    display: grid;
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: .75rem 1rem;
                }
                @media (max-width: 640px) {
                    .kpa-pq-grid { grid-template-columns: 1fr; }
                }
                .kpa-pq-label { display:block; font-size:.72rem; color:#454C59; margin-bottom:.15rem; }
                .kpa-pq-value { font-size:.92rem; font-weight:600; color:#13141C; }
                .kpa-pq table { width:100%; border-collapse: collapse; }
                .kpa-pq th, .kpa-pq td {
                    padding: .7rem .55rem;
                    border-bottom: 1px solid #E5E9E4;
                    text-align: right;
                    font-size: .85rem;
                }
                .kpa-pq th { color:#454C59; font-weight:600; background:#F7FBF9; }
                .kpa-pq-totals .row {
                    display:flex; justify-content:space-between; gap:1rem;
                    padding: .35rem 0; font-size: .9rem;
                    color: #454C59;
                }
                .kpa-pq-totals .row.final {
                    border-top: 1px solid #E5E9E4;
                    margin-top: .55rem; padding-top: .7rem;
                    font-size: 1.05rem; font-weight: 800; color: #042530;
                }
                .kpa-pq-actions {
                    display:flex; flex-wrap:wrap; gap:.65rem; justify-content:center;
                    padding: 1rem 1.25rem 1.25rem;
                }
                .kpa-pq-notes {
                    margin-top:1rem;padding-top:.85rem;border-top:1px solid #E5E9E4;color:#454C59;font-size:.9rem;line-height:1.8;
                }
            </style>

            <div class="kpa-ui-card mb-4 overflow-hidden">
                <div class="kpa-pq-brand">
                    <img src="{{ \Packages\Settings\Helpers\SettingsHelper::getLogoUrl('main') }}" alt="logo">
                    <p>شماره {{ $quote->quote_number }} · {{ $quote->displayStatus() }}</p>
                </div>
            </div>

            @if ($errors->any())
                <x-public.ui.alert type="error" class="mb-4">
                    @foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach
                </x-public.ui.alert>
            @endif

            @php $inactive = ! $payable && $quote->status !== \Packages\Sales\Models\Quote::STATUS_CONVERTED; @endphp
            @if ($inactive)
                <x-public.ui.alert type="info" class="mb-4">
                    این پیش‌فاکتور منقضی، باطل یا غیرقابل پرداخت است.
                </x-public.ui.alert>
            @endif

            <div class="kpa-ui-card mb-4">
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
                        <div class="kpa-pq-notes">
                            {{ $quote->customer_notes }}
                        </div>
                    @endif
                </div>
            </div>

            <div class="kpa-ui-card mb-4 overflow-hidden">
                <div class="table-responsive">
                    <table>
                        <thead>
                        <tr>
                            <th>شرح</th>
                            <th>تعداد</th>
                            <th>فی</th>
                            <th>تخفیف %</th>
                            <th>مبلغ تخفیف</th>
                            <th>جمع</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($quote->items as $item)
                            <tr>
                                <td>{{ $item->product_name_snapshot }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ number_format((float) $item->unit_price) }}</td>
                                <td>{{ (int) ($item->discount_percent ?? 0) }}٪</td>
                                <td>{{ number_format((float) ($item->discount_amount ?? 0)) }}</td>
                                <td>{{ number_format((float) $item->line_total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="kpa-ui-card mb-4">
                <div class="kpa-pq-body kpa-pq-totals">
                    <div class="row"><span>جمع</span><span>{{ number_format((float) $quote->subtotal) }}</span></div>
                    <div class="row"><span>تخفیف</span><span>{{ number_format((float) $quote->discount_amount) }}</span></div>
                    <div class="row"><span>مالیات و عوارض</span><span>{{ number_format((float) $quote->tax_amount) }}</span></div>
                    <div class="row final"><span>مبلغ نهایی</span><span>{{ number_format((float) $quote->total_amount) }} ریال</span></div>
                </div>
            </div>

            <div class="kpa-pq-actions">
                <x-public.ui.btn :href="route('phone-quote.pdf', ['token' => $token])" variant="outline">دانلود PDF</x-public.ui.btn>
                @if ($payable)
                    <form method="POST" action="{{ route('phone-quote.pay', ['token' => $token]) }}">
                        @csrf
                        <x-public.ui.btn type="submit" variant="primary">تأیید و پرداخت آنلاین</x-public.ui.btn>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection