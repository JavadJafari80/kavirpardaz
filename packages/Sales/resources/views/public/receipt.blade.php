<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>{{ $isPaid ? 'رسید پرداخت' : 'پیش‌فاکتور' }} — سفارش {{ $order->order_number }}</title>
    <link href="https://fonts.googleapis.com/css2?family=SG Kara:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        @page { size: A4; margin: 12mm; }

        * { box-sizing: border-box; }

        body {
            font-family: 'SG Kara', sans-serif;
            color: #13141C;
            background: #f5f6f4;
            margin: 0;
            padding: 1rem;
        }

        .kp-doc {
            max-width: 780px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #E5E9E4;
            border-radius: 12px;
            padding: 2rem;
        }

        .kp-doc-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            border-bottom: 2px solid #042530;
            padding-bottom: 1rem;
            margin-bottom: 1.2rem;
        }

        .kp-brand h1 {
            font-size: 1.15rem;
            font-weight: 800;
            color: #042530;
            margin: 0 0 0.3rem;
        }

        .kp-brand p {
            font-size: 0.72rem;
            color: #758078;
            margin: 0.1rem 0;
        }

        .kp-doc-type {
            text-align: left;
        }

        .kp-doc-type h2 {
            font-size: 1rem;
            font-weight: 800;
            color: #93B029;
            margin: 0 0 0.3rem;
        }

        .kp-doc-type .kp-state {
            display: inline-block;
            font-size: 0.72rem;
            font-weight: 700;
            border-radius: 999px;
            padding: 0.25rem 0.8rem;
        }

        .kp-state--paid { background: #EDF4F0; color: #042530; }
        .kp-state--pending { background: #FBF4E3; color: #8A6B2E; }

        .kp-meta {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.35rem 1.5rem;
            font-size: 0.78rem;
            margin-bottom: 1.2rem;
        }

        .kp-meta div {
            display: flex;
            justify-content: space-between;
            gap: 0.5rem;
            border-bottom: 1px dashed #E5E9E4;
            padding: 0.3rem 0;
            color: #758078;
        }

        .kp-meta strong { color: #13141C; direction: ltr; }
        .kp-meta strong.rtl { direction: rtl; }

        .kp-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.78rem;
            margin-bottom: 1rem;
        }

        .kp-table th {
            background: #042530;
            color: #fff;
            font-weight: 700;
            padding: 0.5rem;
            text-align: right;
        }

        .kp-table td {
            border-bottom: 1px solid #E5E9E4;
            padding: 0.5rem;
        }

        .kp-table td.num, .kp-table th.num { text-align: left; direction: ltr; }

        .kp-totals {
            margin-inline-start: auto;
            width: 320px;
            font-size: 0.8rem;
        }

        .kp-totals div {
            display: flex;
            justify-content: space-between;
            padding: 0.3rem 0;
            color: #758078;
        }

        .kp-totals div.kp-grand {
            border-top: 1px solid #042530;
            margin-top: 0.4rem;
            padding-top: 0.6rem;
            font-weight: 800;
            font-size: 0.95rem;
            color: #042530;
        }

        .kp-track {
            margin-top: 1.2rem;
            background: #FBF4E3;
            border: 1px solid #B2D235;
            border-radius: 8px;
            padding: 0.7rem 1rem;
            font-size: 0.75rem;
            color: #8A6B2E;
            display: flex;
            justify-content: space-between;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .kp-foot {
            margin-top: 1.4rem;
            font-size: 0.68rem;
            color: #9AA59B;
            line-height: 1.9;
            border-top: 1px dashed #E5E9E4;
            padding-top: 0.8rem;
        }

        .kp-print {
            max-width: 780px;
            margin: 0 auto 1rem;
            text-align: left;
        }

        .kp-print button {
            background: #076E57;
            color: #fff;
            border: 0;
            border-radius: 8px;
            padding: 0.6rem 1.4rem;
            font-family: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        @media print {
            body { background: #fff; padding: 0; }
            .kp-print { display: none; }
            .kp-doc { border: none; border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="kp-print">
        <button onclick="window.print()"><i class="fa-solid fa-print"></i> چاپ سند</button>
    </div>

    <div class="kp-doc">
        <div class="kp-doc-head">
            <div class="kp-brand">
                <h1>{{ \Packages\Settings\Helpers\SettingsHelper::get('company_name', 'شرکت کویر پرداز ارگ') }}</h1>
                <p>تلفن: {{ \Packages\Settings\Helpers\SettingsHelper::get('contact_phone', '۰۲۱-۸۸۸۸۱۲۳۴') }}</p>
                <p>{{ \Packages\Settings\Helpers\SettingsHelper::get('address', '') }}</p>
            </div>
            <div class="kp-doc-type">
                <h2>{{ $isPaid ? 'رسید پرداخت' : 'پیش‌فاکتور' }}</h2>
                <span class="kp-state {{ $isPaid ? 'kp-state--paid' : 'kp-state--pending' }}">
                    {{ $isPaid ? 'پرداخت شده' : 'در انتظار پرداخت' }}
                </span>
            </div>
        </div>

        <div class="kp-meta">
            <div><span>شماره سفارش</span><strong>{{ $order->order_number }}</strong></div>
            <div><span>کد پیگیری سفارش</span><strong>{{ $order->tracking_code }}</strong></div>
            <div><span>تاریخ ثبت</span><strong>{{ $order->created_at?->format('Y-m-d H:i') }}</strong></div>
            @if ($isPaid)
                <div><span>تاریخ پرداخت</span><strong>{{ $order->paid_at?->format('Y-m-d H:i') }}</strong></div>
            @endif
            <div><span>خریدار</span><strong class="rtl">{{ $order->getBuyerDisplayName() }}</strong></div>
            <div><span>موبایل</span><strong>{{ $order->getBuyerDisplayMobile() }}</strong></div>
            @if ($order->buyer_type)
                <div><span>نوع مشتری</span><strong class="rtl">{{ $order->buyer_type === 'company' ? 'شخص حقوقی' : 'شخص حقیقی' }}</strong></div>
            @endif
            @if ($order->buyer_company)
                <div><span>نام شرکت</span><strong class="rtl">{{ $order->buyer_company }}</strong></div>
            @endif
            @if ($order->buyer_national_id)
                <div><span>کد ملی</span><strong>{{ $order->buyer_national_id }}</strong></div>
            @endif
            @if ($order->buyer_company_national_id)
                <div><span>شناسه ملی شرکت</span><strong>{{ $order->buyer_company_national_id }}</strong></div>
            @endif
            @if ($order->buyer_address)
                <div><span>آدرس</span><strong class="rtl">{{ $order->buyer_address }}</strong></div>
            @endif
            @if ($order->buyer_postal_code)
                <div><span>کد پستی</span><strong>{{ $order->buyer_postal_code }}</strong></div>
            @endif
        </div>

        <table class="kp-table">
            <thead>
            <tr>
                <th style="width: 34%;">شرح</th>
                <th class="num" style="width: 8%;">تعداد</th>
                <th class="num" style="width: 14%;">قیمت واحد</th>
                <th class="num" style="width: 10%;">تخفیف %</th>
                <th class="num" style="width: 14%;">مبلغ تخفیف</th>
                <th class="num" style="width: 20%;">مبلغ کل</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($order->items as $item)
                @php
                    $itemDiscountPercent = (int) ($item->discount_percent ?? 0);
                    $itemDiscountAmount = (float) ($item->discount_amount ?? 0);
                @endphp
                <tr>
                    <td>{{ $item->product_name_snapshot }}</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ number_format((float) $item->unit_price, 0) }}</td>
                    <td class="num">{{ $itemDiscountPercent }}٪</td>
                    <td class="num">{{ $itemDiscountAmount > 0 ? number_format($itemDiscountAmount, 0) : '—' }}</td>
                    <td class="num">{{ number_format((float) $item->line_total, 0) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <div class="kp-totals">
            <div><span>جمع کل</span><span>{{ number_format((float) $order->subtotal, 0) }} {{ $order->getCurrency() }}</span></div>
            @if ((float) $order->discount_amount > 0)
                <div><span>تخفیف</span><span>−{{ number_format((float) $order->discount_amount, 0) }} {{ $order->getCurrency() }}</span></div>
            @endif
            <div><span>مالیات و عوارض</span><span>{{ number_format((float) $order->tax_amount, 0) }} {{ $order->getCurrency() }}</span></div>
            <div class="kp-grand">
                <span>{{ $isPaid ? 'مبلغ پرداخت‌شده' : 'مبلغ قابل پرداخت' }}</span>
                <span>{{ number_format((float) ($isPaid ? $order->paid_amount : $order->total_amount), 0) }} {{ $order->getCurrency() }}</span>
            </div>
        </div>

        @if ($isPaid && $payment)
            <div class="kp-track">
                <span>شماره پیگیری بانکی: <strong dir="ltr">{{ $payment->gateway_transaction_id ?? $payment->transaction_reference }}</strong></span>
                <span>مرجع تراکنش: <strong dir="ltr">{{ $payment->transaction_reference }}</strong></span>
                <span>درگاه: {{ $payment->gateway }}</span>
            </div>
        @else
            <div class="kp-track">
                <span>این سند یک پیش‌فاکتور است و به‌تنهایی سند پرداخت محسوب نمی‌شود.</span>
            </div>
        @endif

        <p class="kp-foot">
            این سند به‌صورت خودکار تولید شده و پیش‌فاکتور/رسید پرداخت محسوب می‌شود؛ فاکتور رسمی فروش با اطلاعاتی جداگانه و بر اساس الزامات قانونی صادر می‌گردد.
            {{ \Packages\Settings\Helpers\SettingsHelper::get('site_title', 'کویـر پرداز ارگ') }}
        </p>
    </div>
</body>
</html>
