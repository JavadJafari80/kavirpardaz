<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class VerificationEmail extends Notification
{
    use Queueable, SerializesModels;

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        // ساخت لینک تایید ایمیل به صورت دستی
        $verificationUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60), // لینک ۶۰ دقیقه معتبر است
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );

        return (new \Illuminate\Mail\Mailable)
            ->to($notifiable->email)
            ->subject('تایید آدرس ایمیل - وبسایت دانشگاه')
            ->view('emails.verification')
            ->with([
                'url' => $verificationUrl,
            ]);
    }
}
