@extends('emails.layouts.master')

@section('content')
    <h3 style="color: #333; margin-top: 0;">بازیابی کلمه عبور</h3>

    <p>سلام کاربر گرامی،</p>
    <p>درخواستی برای تغییر رمز عبور حساب کاربری شما دریافت کردیم. اگر شما این درخواست را نداده‌اید، لطفاً این ایمیل را نادیده بگیرید.</p>

    <div style="text-align: center;">
        <a href="{{ route('password.reset', $token) }}" class="btn" target="_blank">
            تغییر رمز عبور
        </a>
    </div>

    <p style="font-size: 0.9em; color: #666;">
        این لینک تنها به مدت <strong>۶۰ دقیقه</strong> معتبر است.
    </p>
@endsection