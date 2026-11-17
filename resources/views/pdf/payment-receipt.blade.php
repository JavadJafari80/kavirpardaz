@extends('pdf.layouts.master')

@section('content')
<div class="header">
    <div class="logo">{{ $companyName }}</div>
    <div class="company-info">
        <div>تلفن: {{ $companyPhone }}</div>
        <div>آدرس: {{ $companyAddress }}</div>
        <div>وبسایت: {{ $companyWebsite }}</div>
    </div>
</div>

<div style="display:flex; justify-content:space-between; margin-bottom:24px;">
    <div>
        <strong>نوع سند:</strong> دریافت پرداخت<br>
        <strong>شماره پرداخت:</strong> {{ $payment->transaction_reference }}<br>
        <strong>تاریخ:</strong> {{ $payment->paid_at?->format('Y/m/d H:i') ?? $payment->created_at->format('Y/m/d H:i') }}<br>
        <strong>روش:</strong> {{ $payment->gateway }}
    </div>
    <div style="text-align:left;">
        <strong>مشتری:</strong> {{ $payment->customer->full_name ?? '---' }}<br>
        <strong>سفارش:</strong> {{ $payment->order->order_number ?? '---' }}<br>
        <strong>مبلغ:</strong> {{ number_format($payment->amount, 0, '.', ',') }} ریال
    </div>
</div>

<table style="width:60%; margin:0 auto;">
    <tr><td>مبلغ پرداختی:</td><td>{{ number_format($payment->amount, 0, '.', ',') }} ریال</td></tr>
    <tr><td>کد رهگیری:</td><td>{{ $payment->transaction_reference }}</td></tr>
    <tr><td>وضعیت:</td><td>{{ $payment->getStatusLabel() }}</td></tr>
</table>

<div class="footer">
    این سند به عنوان سند پرداخت صادر شده است.
</div>
@endsection
