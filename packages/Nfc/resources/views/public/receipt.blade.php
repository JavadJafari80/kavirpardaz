<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $receiptTitle }}</title>
    <link rel="stylesheet" href="{{ asset('css/nfc-card.css') }}?v={{ filemtime(public_path('css/nfc-card.css')) }}">
</head>
<body>
    <main class="profile-shell profile-shell--compact">
        <header class="topbar">
            <div class="brand">
                <img src="{{ $logoUrl }}" alt="{{ $company }}">
                <span class="brand-name">{{ $company }}</span>
            </div>
        </header>
        <section class="intro">
            <h1>{{ $receiptTitle }}</h1>
            <p class="company">پرداخت موفق</p>
        </section>
        <section class="panel about">
            <p>پرداخت‌کننده: {{ $payment->payer_name }}</p>
            <p>موبایل: {{ $payment->payer_mobile }}</p>
            <p>دارنده کارت: {{ $payment->owner_name }}</p>
            <p>مبلغ: {{ number_format($payment->amount) }} تومان</p>
            <p>{{ $amountWords }}</p>
            <p>شماره پیگیری: <span id="track">{{ $payment->tracking_code }}</span></p>
            <p>مرجع بانکی: {{ $payment->ref_id }}</p>
            <p>زمان: {{ fa_datetime($payment->paid_at) }}</p>
            <p>کد رسید: {{ $payment->receipt_code }}</p>
            @if ($payment->description)<p>توضیحات: {{ $payment->description }}</p>@endif
            <p>{{ $receiptFooter }}</p>
        </section>
        <div class="actions" style="margin-top:16px;">
            <button class="action secondary" type="button" onclick="window.print()">چاپ رسید</button>
            <a class="action primary" href="{{ route('nfc.receipt.pdf', $payment->receipt_token) }}">ذخیره PDF</a>
            <button class="action secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('track').textContent)">کپی پیگیری</button>
            <button class="action secondary" type="button" id="share-receipt">اشتراک رسید</button>
        </div>
        <p style="text-align:center;margin-top:14px;"><a href="{{ route('nfc.card', $payment->card?->slug) }}" class="company">بازگشت به کارت</a></p>
    </main>
    <script>
        document.getElementById('share-receipt')?.addEventListener('click', async () => {
            const url = location.href;
            if (navigator.share) await navigator.share({title: @json($receiptTitle), url});
            else { await navigator.clipboard.writeText(url); alert('لینک رسید کپی شد.'); }
        });
    </script>
</body>
</html>
