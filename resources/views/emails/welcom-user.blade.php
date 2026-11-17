{{-- resources/views/emails/welcome-user.blade.php --}}
@extends('emails.master')

@section('email-content')
    <h2 class="greeting">سلام {{ $user->name }} عزیز! 👋</h2>

    <div class="content">
        <p>به <strong>{{ config('app.name') }}</strong> خوش آمدید! ما خیلی خوشحالیم که شما به جمع ما پیوستید.</p>

        <p>حساب کاربری شما با موفقیت ایجاد شد و اکنون می‌توانید از تمام امکانات پلتفرم استفاده کنید.</p>

        <div class="highlight">
            <strong>مشخصات حساب شما:</strong><br>
            ایمیل: {{ $user->email }}<br>
            تاریخ عضویت: {{ jdate($user->created_at)->format('Y/m/d') }}
        </div>

        <p>برای شروع، می‌توانید با کلیک بر روی دکمه زیر وارد حساب کاربری خود شوید:</p>
    </div>

    <div style="text-align: center;">
        <a href="{{ route('login') }}" class="button">
            🚀 ورود به حساب کاربری
        </a>
    </div>

    <div class="content" style="margin-top: 30px;">
        <p><strong>نکات مهم:</strong></p>
        <ul style="margin-right: 20px;">
            <li>رمز عبور خود را در اختیار دیگران قرار ندهید</li>
            <li>برای امنیت بیشتر، از رمز عبور قوی استفاده کنید</li>
            <li>می‌توانید از بخش پروفایل، اطلاعات خود را به روزرسانی کنید</li>
        </ul>
    </div>

    <div style="margin-top: 30px; padding-top: 20px; border-top: 1px dashed #eee;">
        <p style="color: #666; font-size: 14px;">
            در صورت بروز هرگونه مشکل، با پشتیبانی تماس بگیرید:<br>
            📧 {{ config('mail.from.address') }}<br>
            📞 021-12345678
        </p>
    </div>
@endsection