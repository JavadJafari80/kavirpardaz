<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><style>body{font-family: dejavusans, sans-serif; direction: rtl;}</style></head>
<body>
    <h2>{{ $receiptTitle }}</h2>
    <p>وضعیت: پرداخت موفق</p>
    <p>شرکت: {{ $company }}</p>
    <p>پرداخت‌کننده: {{ $payment->payer_name }}</p>
    <p>موبایل: {{ $payment->payer_mobile }}</p>
    <p>دارنده کارت: {{ $payment->owner_name }}</p>
    <p>مبلغ: {{ number_format($payment->amount) }} تومان</p>
    <p>{{ $amountWords }}</p>
    <p>پیگیری: {{ $payment->tracking_code }}</p>
    <p>مرجع: {{ $payment->ref_id }}</p>
    <p>کد رسید: {{ $payment->receipt_code }}</p>
    <p>{{ $receiptFooter }}</p>
</body>
</html>
