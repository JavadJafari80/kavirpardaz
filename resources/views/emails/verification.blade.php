@extends('emails.layouts.master')

@section('content')
    <h3 style="color: #333; margin-top: 0;">تایید آدرس ایمیل</h3>

    <p>سلام {{$notifiable->name ?? 'کاربر گرامی'}}،</p>
    <p>ممنون که در وبسایت ما ثبت‌نام کردید. لطفاً برای فعال‌سازی حساب کاربری و دسترسی به تمام بخش‌ها، آدرس ایمیل خود را تایید کنید.</p>

    <div style="text-align: center;">
        <a href="{{ $url }}" class="btn" target="_blank">
            تایید ایمیل
        </a>
    </div>

    <p style="font-size: 0.9em; color: #666;">
        اگر دکمه کار نمی‌کند، لینک زیر را در مرورگر خود کپی کنید:<br>
        <a href="{{ $url }}" style="color: #00a4a6; word-break: break-all;">{{ $url }}</a>
    </p>

    <p style="font-size: 0.9em; color: #999;">
        اگر شما این حساب را نساخته‌اید، لطفاً این ایمیل را نادیده بگیرید.
    </p>
@endsection