<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>در حال انتقال به درگاه پرداخت…</title>
    <style>
        body { font-family: 'Vazirmatn', sans-serif; background: #F5F4EF; color: #123D32; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .box { background: #fff; padding: 2rem 3rem; border-radius: 12px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,.08); }
        h1 { font-size: 1rem; }
    </style>
</head>
<body>
    <div class="box">
        <h1>در حال انتقال به درگاه پرداخت…</h1>
        <p>چند لحظه صبر کنید؛ اگر انتقال خودکار انجام نشد دکمه زیر را بزنید.</p>
        <form method="POST" action="{{ $redirectUrl }}">
            @foreach ($fields as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <button type="submit">ادامه به درگاه پرداخت</button>
        </form>
    </div>
    <script>document.forms[0].submit();</script>
</body>
</html>
