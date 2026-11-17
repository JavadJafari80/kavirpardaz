<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ایمیل</title>
    <style>
        body { font-family: Tahoma, 'Segoe UI', sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px; }
        .email-container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .email-content { padding: 30px 20px; color: #333; line-height: 1.6; }
        .btn { display: inline-block; padding: 12px 25px; background-color: #00a4a6; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>
<div class="email-container">
    @include('emails.layouts.header')

    <div class="email-content">
        @yield('content')
    </div>

    @include('emails.layouts.footer')
</div>
</body>
</html>