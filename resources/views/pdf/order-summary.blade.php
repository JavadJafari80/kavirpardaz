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
        <strong>نوع سند:</strong> خلاصه سفارش<br>
        <strong>شماره سفارش:</strong> {{ $order->order_number }}<br>
        <strong>تاریخ:</strong> {{ $order->created_at->format('Y/m/d') }}<br>
        <strong>وضعیت:</strong> {{ $order->getStatusLabel() }}<br>
        <strong>وضعیت پرداخت:</strong> {{ $order->getPaymentStatusLabel() }}
    </div>
    <div style="text-align:left;">
        <strong>مشتری:</strong> {{ $order->customer->full_name ?? '---' }}<br>
        @if($order->customer->company_name)
        <strong>شرکت:</strong> {{ $order->customer->company_name }}<br>
        @endif
        @if($order->customer->mobile)
        <strong>تماس:</strong> {{ $order->customer->mobile }}<br>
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
        @foreach($order->items as $index => $item)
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
        <tr><td>جمع کل:</td><td>{{ number_format($order->subtotal, 0, '.', ',') }}</td></tr>
        <tr><td>تخفیف:</td><td>{{ number_format($order->discount_amount, 0, '.', ',') }}</td></tr>
        <tr><td>مالیات:</td><td>{{ number_format($order->tax_amount, 0, '.', ',') }}</td></tr>
        <tr class="total-row"><td>مبلغ نهایی:</td><td>{{ number_format($order->total_amount, 0, '.', ',') }}</td></tr>
        <tr><td>پرداخت شده:</td><td>{{ number_format($order->paid_amount, 0, '.', ',') }}</td></tr>
        <tr><td>باقی‌مانده:</td><td>{{ number_format($order->getOutstandingAmount(), 0, '.', ',') }}</td></tr>
    </table>
</div>

<div class="footer">
    {{ $companyName }} - تمام حقوق این سند مالک شرکت است.
</div>
@endsection
