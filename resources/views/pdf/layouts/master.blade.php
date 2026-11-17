<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'سند' }}</title>
    <style>
        body { font-family: 'Vazirmatn', sans-serif; direction: rtl; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: right; }
        th { background: #1B5142; color: #fff; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #C6A15B; padding-bottom: 16px; margin-bottom: 24px; }
        .logo { font-size: 24px; font-weight: bold; color: #123C32; }
        .company-info { text-align: left; }
        .total-row { font-weight: bold; background: #f5f4ef; }
        .footer { margin-top: 40px; border-top: 1px solid #ccc; padding-top: 12px; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    @yield('content')
</body>
</html>