<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>خطا در پرداخت</title>
    <style>
        body {
            font-family: 'Tahoma', 'Arial', sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #ffffff;
        }
        .header {
            background-color: #dc3545;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .content {
            padding: 30px;
        }
        .error-details {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 20px;
            margin: 20px 0;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            font-weight: bold;
            color: #495057;
        }
        .detail-value {
            color: #212529;
        }
        .error-icon {
            text-align: center;
            margin: 20px 0;
        }
        .error-icon i {
            font-size: 60px;
            color: #dc3545;
        }
        .footer {
            text-align: center;
            padding: 20px;
            color: #6c757d;
            font-size: 14px;
            border-top: 1px solid #dee2e6;
            margin-top: 20px;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
        }
        .btn-danger {
            background-color: #dc3545;
        }
        .info-box {
            background-color: #e7f3ff;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>خطا در پرداخت سفارش</h1>
        <p>{{ config('app.name') }}</p>
    </div>

    <div class="content">
        <div class="error-icon">
            <i class="fas fa-times-circle"></i>
        </div>

        <h2 style="text-align: center; color: #dc3545;">پرداخت سفارش شما ناموفق بود</h2>

        <p style="text-align: center;">متأسفانه پرداخت سفارش شما با خطا مواجه شد.</p>

        <div class="error-details">
            <h3 style="color: #495057; margin-top: 0;">جزئیات خطا</h3>

            <div class="detail-row">
                <span class="detail-label">شماره سفارش:</span>
                <span class="detail-value">{{ $order->order_number }}</span>
            </div>

            <div class="detail-row">
                <span class="detail-label">تاریخ درخواست:</span>
                <span class="detail-value">{{ verta($order->created_at)->format('Y/m/d ساعت H:i') }}</span>
            </div>

            <div class="detail-row">
                <span class="detail-label">مبلغ سفارش:</span>
                <span class="detail-value">{{ number_format($order->total) }} تومان</span>
            </div>

            <div class="detail-row">
                <span class="detail-label">پیغام خطا:</span>
                <span class="detail-value" style="color: #dc3545;">{{ $errorMessage }}</span>
            </div>
        </div>

        <div class="info-box">
            <h4 style="color: #004085; margin-top: 0;">⚠️ توجه مهم</h4>
            <p>در صورتی که مبلغ از حساب شما کسر شده است:</p>
            <ul>
                <li>مبلغ طی ۷۲ ساعت کاری به حساب شما بازمی‌گردد</li>
                <li>نیاز به انجام کار خاصی نیست</li>
                <li>در صورت عدم بازگشت مبلغ، با پشتیبانی تماس بگیرید</li>
            </ul>
        </div>

        <div style="text-align: center; margin: 30px 0;">
            <p>می‌توانید مجدداً برای تکمیل سفارش اقدام کنید:</p>

            <a href="{{ route('checkout.retry', $order->order_number) }}" class="btn btn-danger">
                تلاش مجدد پرداخت
            </a>

            <a href="{{ route('cart') }}" class="btn">
                بازگشت به سبد خرید
            </a>
        </div>
    </div>

    <div class="footer">
        <p>با احترام</p>
        <p>{{ config('app.name') }}</p>
        <p>
            <small>
                این ایمیل به صورت خودکار ارسال شده است. لطفاً به آن پاسخ ندهید.
                <br>
                پشتیبانی: {{ config('app.support_phone') }}
            </small>
        </p>
    </div>
</div>
</body>
</html>