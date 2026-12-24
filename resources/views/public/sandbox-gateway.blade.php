<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>درگاه آزمایشی — پرداخت سفارش {{ $orderNumber ?? $order->order_number }}</title>
    <link href="https://fonts.googleapis.com/css2?family=SG Kara:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'SG Kara', sans-serif;
            background: linear-gradient(160deg, #1f3d33, #295246);
            color: #22302a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 1rem;
        }
        .bank {
            background: #fff;
            width: min(460px, 100%);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 22px 60px rgba(0,0,0,.3);
        }
        .bank-head {
            background: #14322a;
            color: #fff;
            padding: 1rem 1.3rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .bank-head strong { font-size: 0.95rem; }
        .bank-head .sandbox {
            background: rgba(200,162,74,.2);
            border: 1px solid rgba(200,162,74,.5);
            color: #B2D235;
            font-size: 0.68rem;
            border-radius: 999px;
            padding: 0.25rem 0.7rem;
        }
        .bank-body { padding: 1.3rem; }
        .line {
            display: flex;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.82rem;
            color: #6b776f;
            padding: 0.45rem 0;
            border-bottom: 1px dashed #e5e9e4;
        }
        .line strong { color: #14322a; direction: ltr; }
        .line strong.rtl { direction: rtl; }
        .total {
            display: flex;
            justify-content: space-between;
            font-weight: 800;
            font-size: 1rem;
            color: #14322a;
            margin-top: 0.7rem;
            padding-top: 0.7rem;
            border-top: 1px solid #14322a;
        }
        .card-row {
            display: flex;
            gap: 0.5rem;
            margin: 1rem 0;
        }
        .card-row input {
            flex: 1;
            border: 1px solid #d3dacf;
            border-radius: 8px;
            padding: 0.6rem 0.8rem;
            font-family: inherit;
            direction: ltr;
            text-align: left;
        }
        .actions { display: flex; flex-direction: column; gap: 0.5rem; margin-top: 1rem; }
        .actions button {
            border: 0;
            border-radius: 10px;
            padding: 0.8rem 1rem;
            font-family: inherit;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
        }
        .btn-pay { background: #076E57; color: #fff; }
        .btn-fail { background: #fff; color: #B3261E; border: 1px solid #B3261E !important; }
        .btn-cancel { background: #fff; color: #75807f; border: 1px solid #d3dacf !important; }
        .note { font-size: 0.68rem; color: #9aa59b; margin-top: 1rem; line-height: 1.8; text-align: center; }
    </style>
</head>
<body>
    <div class="bank">
        <div class="bank-head">
            <strong>درگاه پرداخت آزمایشی (Sandbox)</strong>
            <span class="sandbox">محیط تست — پول واقعی جابه‌جا نمی‌شود</span>
        </div>
        <div class="bank-body">
            <div class="line"><span>پذیرنده</span><strong class="rtl">{{ \Packages\Settings\Helpers\SettingsHelper::get('company_name', 'شرکت کویر پرداز ارگ') }}</strong></div>
            <div class="line"><span>شماره سفارش</span><strong>{{ $orderNumber ?? $order->order_number }}</strong></div>
            <div class="line"><span>شناسه تراکنش درگاه</span><strong>{{ $payment->transaction_reference }}</strong></div>
            <div class="line"><span>خریدار</span><strong class="rtl">{{ $buyerName ?? $order->getBuyerDisplayName() }}</strong></div>
            <div class="total">
                <span>مبلغ قابل پرداخت</span>
                <span>{{ number_format((float) $payment->amount, 0) }} {{ $currencyLabel ?? $order->getCurrency() }}</span>
            </div>

            <div class="card-row">
                <input type="text" value="6104-3379-1234-5678" readonly aria-label="شماره کارت آزمایشی">
                <input type="text" value="1234" readonly style="max-width: 90px;" aria-label="رمز پویا آزمایشی">
            </div>

            {{-- Simulates the bank server calling /payment/callback with a signed payload --}}
            <form method="POST" action="{{ $callbackRoute ?? route('payment.callback') }}">
                <input type="hidden" name="reference" value="{{ $payment->transaction_reference }}">
                <input type="hidden" name="result" value="success">
                <input type="hidden" name="amount" value="{{ $payment->gateway_amount ?? $payment->amount }}">
                <input type="hidden" name="signature" value="{{ $successSignature }}">
                <button type="submit" class="btn-pay">پرداخت موفق (تست)</button>
            </form>
            <div class="actions">
                <form method="POST" action="{{ $callbackRoute ?? route('payment.callback') }}">
                    <input type="hidden" name="reference" value="{{ $payment->transaction_reference }}">
                    <input type="hidden" name="result" value="failed">
                    <input type="hidden" name="signature" value="{{ $failedSignature }}">
                    <input type="hidden" name="message" value="تراکنش توسط بانک تأیید نشد (خطای آزمایشی).">
                    <button type="submit" class="btn-fail">پرداخت ناموفق (تست)</button>
                </form>
                <form method="POST" action="{{ $callbackRoute ?? route('payment.callback') }}">
                    <input type="hidden" name="reference" value="{{ $payment->transaction_reference }}">
                    <input type="hidden" name="result" value="cancelled">
                    <input type="hidden" name="signature" value="{{ $cancelledSignature }}">
                    <button type="submit" class="btn-cancel">لغو و بازگشت</button>
                </form>
            </div>
            <p class="note">
                این صفحه تنها برای آزمایش جریان پرداخت است. برای زرین‌پال یا سداد، از تب «درگاه پرداخت» در تنظیمات سایت استفاده کنید.
            </p>
        </div>
    </div>
</body>
</html>
