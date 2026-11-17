<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تأیید سفارش | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        @font-face {
            font-family: 'IRANSans';
            src: url('https://cdn.fontcdn.ir/Font/Persian/IRANSans/IRANSansWeb.eot');
            src: url('https://cdn.fontcdn.ir/Font/Persian/IRANSans/IRANSansWeb.woff2') format('woff2'),
            url('https://cdn.fontcdn.ir/Font/Persian/IRANSans/IRANSansWeb.woff') format('woff');
            font-weight: normal;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'IRANSans', 'Tahoma', 'Arial', sans-serif;
            line-height: 1.8;
            color: #2c3e50;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .container {
            max-width: 700px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Header با لوگو */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .logo-container {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
        }

        .logo {
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            animation: logoPulse 2s infinite;
        }

        @keyframes logoPulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .logo i {
            font-size: 50px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .header h1 {
            color: white;
            font-size: 28px;
            font-weight: 700;
            margin: 10px 0 5px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .header p {
            color: rgba(255,255,255,0.9);
            font-size: 16px;
        }

        /* محتوای اصلی */
        .content {
            padding: 40px;
        }

        /* آیکون موفقیت */
        .success-icon {
            text-align: center;
            margin-bottom: 30px;
        }

        .success-icon i {
            font-size: 80px;
            background: linear-gradient(135deg, #10b981, #059669);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: scaleIn 0.6s ease-out;
        }

        @keyframes scaleIn {
            from { transform: scale(0); }
            to { transform: scale(1); }
        }

        .title {
            text-align: center;
            margin-bottom: 30px;
        }

        .title h2 {
            color: #059669;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .title p {
            color: #6b7280;
            font-size: 16px;
        }

        /* فرم دانشگاهی - کارت اطلاعات */
        .university-card {
            background: linear-gradient(145deg, #f8fafc, #ffffff);
            border: 2px solid #e2e8f0;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px -10px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }

        .university-card::before {
            content: '📜';
            position: absolute;
            top: 10px;
            left: 10px;
            font-size: 40px;
            opacity: 0.1;
            transform: rotate(-15deg);
        }

        .university-card::after {
            content: '🎓';
            position: absolute;
            bottom: 10px;
            right: 10px;
            font-size: 40px;
            opacity: 0.1;
            transform: rotate(15deg);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px dashed #cbd5e1;
        }

        .card-header i {
            font-size: 30px;
            color: #667eea;
            background: rgba(102, 126, 234, 0.1);
            padding: 15px;
            border-radius: 15px;
        }

        .card-header h3 {
            color: #2d3748;
            font-size: 20px;
            font-weight: 700;
            margin: 0;
        }

        .card-header p {
            color: #718096;
            font-size: 14px;
            margin: 5px 0 0;
        }

        /* ردیف‌های فرم دانشگاهی */
        .form-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .form-row:hover {
            background: #f1f5f9;
            transform: translateX(-5px);
            border-radius: 10px;
        }

        .form-row:last-child {
            border-bottom: none;
        }

        .label {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #4a5568;
            font-weight: 600;
            font-size: 15px;
        }

        .label i {
            width: 25px;
            color: #667eea;
            font-size: 16px;
        }

        .value {
            color: #2d3748;
            font-weight: 500;
            background: white;
            padding: 5px 15px;
            border-radius: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            font-size: 15px;
        }

        .value.highlight {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            font-weight: 700;
        }

        .value.success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        /* بخش اطلاعات ارسال */
        .shipping-info {
            background: linear-gradient(145deg, #fff5f5, #ffffff);
            border: 2px solid #fecaca;
            border-radius: 20px;
            padding: 25px;
            margin: 30px 0;
            position: relative;
        }

        .shipping-info h4 {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #b91c1c;
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .shipping-info h4 i {
            font-size: 24px;
        }

        .shipping-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .shipping-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .shipping-item i {
            color: #ef4444;
            font-size: 18px;
        }

        /* دکمه‌ها */
        .actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 30px 0;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 30px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            min-width: 180px;
        }

        .btn i {
            font-size: 18px;
            transition: transform 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 10px 20px -5px rgba(102, 126, 234, 0.5);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px -5px rgba(102, 126, 234, 0.7);
        }

        .btn-primary:hover i {
            transform: translateX(5px);
        }

        .btn-secondary {
            background: white;
            color: #4a5568;
            border: 2px solid #e2e8f0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .btn-secondary:hover {
            background: #f8fafc;
            transform: translateY(-3px);
            border-color: #667eea;
        }

        /* فوتر */
        .footer {
            background: linear-gradient(145deg, #f8fafc, #ffffff);
            padding: 30px;
            text-align: center;
            border-top: 2px dashed #cbd5e1;
        }

        .footer p {
            color: #4a5568;
            margin-bottom: 10px;
        }

        .footer small {
            color: #94a3b8;
            font-size: 13px;
            line-height: 1.8;
            display: block;
        }

        .social-links {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }

        .social-link {
            width: 40px;
            height: 40px;
            background: #f1f5f9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .social-link:hover {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            transform: translateY(-3px);
        }

        /* مهر دانشگاهی */
        .university-stamp {
            text-align: center;
            margin-top: 20px;
            opacity: 0.5;
        }

        .university-stamp i {
            font-size: 40px;
            color: #667eea;
            opacity: 0.3;
        }

        /* Responsive */
        @media (max-width: 640px) {
            .content {
                padding: 20px;
            }

            .form-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .shipping-grid {
                grid-template-columns: 1fr;
            }

            .btn {
                width: 100%;
            }

            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body style="direction: rtl">
<div class="container">
    <div class="card">
        <!-- هدر با لوگو -->
        <div class="header">
            <div class="logo-container">
                <div class="logo">
                    <i class="fas fa-university"></i>
                </div>
                <h1>{{ config('app.name') }}</h1>
            </div>
        </div>

        <div class="content">
            <!-- آیکون موفقیت -->
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>

            <div class="title">
                <h2>✅ سفارش شما با موفقیت ثبت شد</h2>
                <p>کد رهگیری: <strong>{{ $order->order_number }}</strong></p>
            </div>

            <!-- فرم دانشگاهی - اطلاعات سفارش -->
            <div class="university-card">
                <div class="card-header">
                    <i class="fas fa-graduation-cap"></i>
                    <div>
                        <h3>فرم ثبت سفارش دانشگاهی</h3>
                        <p>مشخصات و جزئیات سفارش</p>
                    </div>
                </div>

                <div class="form-row">
                    <span class="label">
                        <i class="fas fa-hashtag"></i>
                        شماره سفارش:
                    </span>
                    <span class="value highlight">#{{ $order->order_number }}</span>
                </div>

                <div class="form-row">
                    <span class="label">
                        <i class="fas fa-calendar-alt"></i>
                        تاریخ ثبت:
                    </span>
                    <span class="value">{{ $order->created_at->format('Y/m/d ساعت H:i') }}</span>
                </div>

                <div class="form-row">
                    <span class="label">
                        <i class="fas fa-money-bill-wave"></i>
                        مبلغ کل:
                    </span>
                    <span class="value highlight">{{ number_format($order->total) }} تومان</span>
                </div>

                <div class="form-row">
                    <span class="label">
                        <i class="fas fa-credit-card"></i>
                        وضعیت پرداخت:
                    </span>
                    <span class="value success">
                        <i class="fas fa-check-circle"></i> تأیید شده
                    </span>
                </div>

                @if($order->payment_reference_id)
                    <div class="form-row">
                    <span class="label">
                        <i class="fas fa-clipboard-list"></i>
                        شماره پیگیری بانکی:
                    </span>
                        <span class="value">{{ $order->payment_reference_id }}</span>
                    </div>
                @endif

                @if($order->card_number)
                    <div class="form-row">
                    <span class="label">
                        <i class="fas fa-credit-card"></i>
                        شماره کارت:
                    </span>
                        <span class="value">{{ substr($order->card_number, 0, 4) }}******{{ substr($order->card_number, -4) }}</span>
                    </div>
                @endif

                <div class="form-row">
                    <span class="label">
                        <i class="fas fa-truck"></i>
                        روش ارسال:
                    </span>
                    <span class="value">{{ $order->shipping_method ?? 'پست پیشتاز' }}</span>
                </div>

                <!-- مهر دانشگاهی -->
                <div class="university-stamp">
                    <i class="fas fa-stamp"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-stamp"></i>
                </div>
            </div>

            <!-- اطلاعات ارسال (بخش اداری) -->
            <div class="shipping-info">
                <h4>
                    <i class="fas fa-map-marker-alt"></i>
                    اطلاعات تحویل گیرنده
                </h4>
                <div class="shipping-grid">
                    <div class="shipping-item">
                        <i class="fas fa-user"></i>
                        <span>{{ $order->customer_name }}</span>
                    </div>
                    <div class="shipping-item">
                        <i class="fas fa-phone"></i>
                        <span>{{ $order->customer_phone }}</span>
                    </div>
                    <div class="shipping-item" style="grid-column: span 2;">
                        <i class="fas fa-map-marked-alt"></i>
                        <span>{{ $order->customer_address }}</span>
                    </div>
                </div>
            </div>

            <!-- دکمه‌های اقدام -->
            <div class="actions">
                <a href="{{ route('orders.done') }}" class="btn btn-primary">
                    <i class="fas fa-eye"></i>
                    مشاهده جزئیات سفارش
                </a>
                <a href="{{ url('/') }}" class="btn btn-secondary">
                    <i class="fas fa-home"></i>
                    بازگشت به سایت
                </a>
            </div>
        </div>

        <!-- فوتر با اطلاعات دانشگاهی -->
        <div class="footer">
            <p>با تشکر از خرید شما</p>
            <p>📚 {{ config('app.name') }} - مرکز تجارت الکترونیک دانشگاهی</p>

            <!-- لینک‌های اجتماعی -->
            <div class="social-links">
                <a href="#" class="social-link"><i class="fab fa-telegram"></i></a>
                <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                <a href="#" class="social-link"><i class="fab fa-whatsapp"></i></a>
                <a href="#" class="social-link"><i class="fab fa-linkedin"></i></a>
            </div>

            <small>
                <i class="fas fa-envelope"></i> support@{{ config('app.domain') }} |
                <i class="fas fa-phone"></i> 021-12345678
                <br>
                <i class="fas fa-clock"></i> ساعات پاسخگویی: ۸ صبح تا ۸ شب
                <br>
                <br>
                این ایمیل به صورت خودکار ارسال شده است. لطفاً به آن پاسخ ندهید.
                <br>
                در صورت هرگونه سوال با پشتیبانی تماس بگیرید.
            </small>
        </div>
    </div>
</div>
</body>
</html>