{{-- resources/views/emails/welcome.blade.php --}}
        <!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? 'ایمیل از ' . config('app.name') }}</title>
    <style>
        /* استایل اصلی */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tahoma', 'Segoe UI', sans-serif;
        }

        body {
            background-color: #f5f5f5;
            padding: 20px;
            line-height: 1.6;
            color: #333;
        }

        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        /* هدر */
        .email-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .logo {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .logo-icon {
            font-size: 40px;
            margin-bottom: 15px;
            display: inline-block;
        }

        /* بدنه */
        .email-body {
            padding: 40px 30px;
        }

        .greeting {
            font-size: 20px;
            margin-bottom: 20px;
            color: #333;
        }

        .content {
            font-size: 16px;
            color: #555;
            margin-bottom: 30px;
        }

        .highlight {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            border-right: 4px solid #667eea;
            margin: 20px 0;
        }

        /* دکمه */
        .button {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white !important;
            text-decoration: none;
            padding: 14px 32px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 16px;
            margin: 20px 0;
            text-align: center;
            transition: all 0.3s ease;
        }

        .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        /* فوتر */
        .email-footer {
            background-color: #f8f9fa;
            padding: 25px 30px;
            text-align: center;
            color: #666;
            font-size: 14px;
            border-top: 1px solid #eee;
        }

        .social-links {
            margin-top: 15px;
        }

        .social-icon {
            color: #667eea;
            margin: 0 10px;
            font-size: 20px;
            text-decoration: none;
        }

        /* رسپانسیو */
        @media (max-width: 600px) {
            .email-body, .email-footer {
                padding: 25px 20px;
            }

            .button {
                display: block;
                margin: 25px 0;
            }
        }
    </style>
</head>
<body>
<div class="email-container">
    <!-- هدر -->
    <div class="email-header">
        <div class="logo-icon">🚀</div>
        <h1 class="logo">{{ config('app.name') }}</h1>
        <p>{{ $subject ?? 'خوش آمدید' }}</p>
    </div>

    <!-- بدنه -->
    <div class="email-body">
        @if(isset($greeting))
            <h2 class="greeting">{{ $greeting }}</h2>
        @endif

        @if(isset($content))
            <div class="content">
                {!! nl2br(e($content)) !!}
            </div>
        @endif

        @if(isset($highlight))
            <div class="highlight">
                {{ $highlight }}
            </div>
        @endif

        @if(isset($button))
            <div style="text-align: center;">
                <a href="{{ $button['url'] }}" class="button">
                    {{ $button['text'] }}
                </a>
            </div>
        @endif

        @yield('email-content')
    </div>

    <!-- فوتر -->
    <div class="email-footer">
        <p>این ایمیل به صورت خودکار ارسال شده است. لطفاً به آن پاسخ ندهید.</p>
        <p>اگر درخواست این ایمیل را نکرده‌اید، می‌توانید آن را نادیده بگیرید.</p>

        <div class="social-links">
            <a href="{{ url('/') }}" class="social-icon">🌐</a>
            <a href="https://t.me/yourchannel" class="social-icon">📱</a>
            <a href="https://instagram.com/yourpage" class="social-icon">📷</a>
        </div>

        <p style="margin-top: 15px; font-size: 12px; color: #999;">
            © {{ date('Y') }} {{ config('app.name') }}. تمامی حقوق محفوظ است.
        </p>
    </div>
</div>
</body>
</html>