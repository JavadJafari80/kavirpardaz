@extends('pdf.layouts.master')

@section('content')
<div class="header">
    <div class="logo">{{ $companyName }}</div>
    <div class="company-info">
        <div>تلفن: {{ $companyPhone }}</div>
        <div>آدرس: {{ $companyAddress }}</div>
        <div>وبسایت: {{ $companyWebsite }}</div>
        @if($taxId)
        <div>شناسه مالیاتی: {{ $taxId }}</div>
        @endif
    </div>
</div>

<div style="display:flex; justify-content:space-between; margin-bottom:24px;">
    <div>
        <strong>نوع سند:</strong> پیشنهاد قیمت<br>
        <strong>شماره:</strong> {{ $quote->quote_number }}<br>
        <strong>تاریخ:</strong> {{ $quote->created_at->format('Y/m/d') }}<br>
        @if($quote->valid_until)
        <strong>عتبر تا:</strong> {{ $quote->valid_until->format('Y/m/d') }}<br>
        @endif
    </div>
    <div style="text-align:left;">
        <strong>مشتری:</strong> {{ $quote->customer_name }}<br>
        @if($quote->customer_company)
        <strong>شرکت:</strong> {{ $quote->customer_company }}<br>
        @endif
        @if($quote->customer_phone)
        <strong>تماس:</strong> {{ $quote->customer_phone }}<br>
        @endif
        @if($quote->customer_email)
        <strong>ایمیل:</strong> {{ $quote->customer_email }}<br>
        @endif
        @if($quote->customer_address)
        <strong>آدرس:</strong> {{ $quote->customer_address }}<br>
        @endif
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>ردیف</th>
            <th>نام محصول</th>
            <th>کد</th>
            <th>تعداد</th>
            <th>قیمت واحد</th>
            <th>جمع</th>
        </tr>
    </thead>
    <tbody>
        @foreach($quote->items as $index => $item)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td>{{ $item->product_name_snapshot }}</td>
            <td>{{ $item->sku_snapshot }}</td>
            <td>{{ $item->quantity }}</td>
            <td>{{ number_format($item->unit_price, 0, '.', ',') }}</td>
            <td>{{ number_format($item->line_total, 0, '.', ',') }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<div style="margin-top:16px; display:flex; justify-content:flex-end;">
    <table style="width:60%;">
        <tr><td>جمع کل:</td><td>{{ number_format($quote->subtotal, 0, '.', ',') }}</td></tr>
        <tr><td>تخفیف:</td><td>{{ number_format($quote->discount_amount, 0, '.', ',') }}</td></tr>
        <tr><td>مالیات:</td><td>{{ number_format($quote->tax_amount, 0, '.', ',') }}</td></tr>
        <tr class="total-row"><td>مبلغ نهایی:</td><td>{{ number_format($quote->total_amount, 0, '.', ',') }}</td></tr>
    </table>
</div>

@if($quote->terms)
<div style="margin-top:24px;">
    <strong>شرایط و اصطلاحات:</strong>
    <p>{{ $quote->terms }}</p>
</div>
<div class="footer">
    {{ $companyName }} - تمام حقوق این سند مالک شرکت است.
</div>
@endif
@endsection
